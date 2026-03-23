<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreditController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $transactions = $user->creditTransactions()
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get();

        return response()->json([
            'credits' => $user->credits,
            'role' => $user->role,
            'transactions' => $transactions,
        ]);
    }

    public function deduct(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $amount = $request->input('amount');
        $description = $request->input('description');

        $result = DB::transaction(function () use ($user, $amount, $description) {
            $lockedUser = User::lockForUpdate()->find($user->id);

            if ($lockedUser->role !== User::ROLE_ADMIN && !$lockedUser->hasCredits($amount)) {
                return null;
            }

            if ($lockedUser->role === User::ROLE_ADMIN) {
                $newBalance = $lockedUser->credits;
            } else {
                $newBalance = $lockedUser->credits - $amount;
                $lockedUser->update(['credits' => $newBalance]);
            }

            CreditTransaction::create([
                'user_id' => $lockedUser->id,
                'amount' => -$amount,
                'balance_after' => $newBalance,
                'type' => 'usage',
                'description' => $description,
            ]);

            return $lockedUser->fresh();
        });

        if ($result === null) {
            return response()->json([
                'message' => 'Insufficient credits.',
                'credits_remaining' => $user->fresh()->credits,
            ], 403);
        }

        return response()->json([
            'message' => 'Credits deducted successfully.',
            'credits_remaining' => $result->credits,
        ]);
    }
}
