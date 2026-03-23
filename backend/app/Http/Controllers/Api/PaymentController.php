<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\Payment;
use App\Models\User;
use App\Services\CreditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Razorpay\Api\Api;
use Razorpay\Api\Errors\SignatureVerificationError;

class PaymentController extends Controller
{
    private CreditService $creditService;

    public function __construct(CreditService $creditService)
    {
        $this->creditService = $creditService;
    }

    /**
     * Create a Razorpay order for Pro plan upgrade.
     *
     * POST /api/v1/payment/create-order
     */
    public function createOrder(Request $request): JsonResponse
    {
        $request->validate([
            'plan' => 'required|string|in:pro',
        ]);

        $user = $request->user();
        $amount = config('razorpay.pro_plan_amount');

        try {
            $api = new Api(config('razorpay.key_id'), config('razorpay.key_secret'));

            $order = $api->order->create([
                'amount' => $amount,
                'currency' => 'INR',
                'receipt' => 'rcpt_' . $user->id . '_' . time(),
            ]);

            Payment::create([
                'user_id' => $user->id,
                'razorpay_order_id' => $order->id,
                'amount_paise' => $amount,
                'currency' => 'INR',
                'plan' => 'pro',
                'credits_granted' => config('razorpay.pro_plan_credits'),
                'status' => 'created',
            ]);

            return response()->json([
                'order_id' => $order->id,
                'amount' => $amount,
                'currency' => 'INR',
                'key_id' => config('razorpay.key_id'),
                'user_name' => $user->name,
                'user_email' => $user->email,
            ]);
        } catch (\Exception $e) {
            Log::error('Razorpay order creation failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Failed to create payment order. Please try again.',
            ], 500);
        }
    }

    /**
     * Verify Razorpay payment and upgrade user.
     *
     * POST /api/v1/payment/verify
     */
    public function verifyPayment(Request $request): JsonResponse
    {
        $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $payment = Payment::where('razorpay_order_id', $request->razorpay_order_id)
            ->where('user_id', $request->user()->id)
            ->where('status', 'created')
            ->first();

        if (!$payment) {
            return response()->json([
                'message' => 'Payment order not found or already processed.',
            ], 404);
        }

        // Verify signature
        try {
            $api = new Api(config('razorpay.key_id'), config('razorpay.key_secret'));

            $api->utility->verifyPaymentSignature([
                'razorpay_order_id' => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature' => $request->razorpay_signature,
            ]);
        } catch (SignatureVerificationError $e) {
            $payment->update([
                'status' => 'failed',
                'razorpay_payment_id' => $request->razorpay_payment_id,
            ]);

            Log::warning('Razorpay signature verification failed', [
                'user_id' => $request->user()->id,
                'order_id' => $request->razorpay_order_id,
            ]);

            return response()->json([
                'message' => 'Payment verification failed. Please contact support.',
            ], 400);
        }

        // Signature valid — process payment
        $user = $request->user();
        $creditsToAdd = $payment->credits_granted;

        DB::transaction(function () use ($payment, $user, $request, $creditsToAdd) {
            $payment->update([
                'status' => 'paid',
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature' => $request->razorpay_signature,
            ]);

            // Upgrade role to pro if currently free
            if ($user->isFree()) {
                $user->role = User::ROLE_PRO;
                $user->save();
            }

            // Add credits
            $this->creditService->addCredits(
                $user,
                $creditsToAdd,
                'upgrade',
                'Pro plan payment - +' . $creditsToAdd . ' credits'
            );
        });

        // Refresh user data
        $user->refresh();

        return response()->json([
            'message' => 'Payment successful! You are now a Pro user.',
            'user' => new UserResource($user),
            'credits_remaining' => $user->credits,
        ]);
    }
}
