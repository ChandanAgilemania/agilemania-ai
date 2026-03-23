<?php

namespace App\Services;

use App\Exceptions\InsufficientCreditsException;
use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CreditService
{
    /**
     * Check if a user has enough credits.
     */
    public function hasCredits(User $user, int $amount = 1): bool
    {
        return $user->credits >= $amount;
    }

    /**
     * Deduct credits from a user with pessimistic locking.
     *
     * @throws InsufficientCreditsException
     */
    public function deduct(User $user, int $amount, string $description): CreditTransaction
    {
        return DB::transaction(function () use ($user, $amount, $description) {
            // Pessimistic lock to prevent race conditions
            $lockedUser = User::lockForUpdate()->find($user->id);

            if (!$lockedUser->hasCredits($amount)) {
                throw new InsufficientCreditsException(
                    $lockedUser->credits,
                    $amount
                );
            }

            $lockedUser->credits -= $amount;
            $lockedUser->save();

            $transaction = CreditTransaction::create([
                'user_id' => $lockedUser->id,
                'amount' => -$amount,
                'balance_after' => $lockedUser->credits,
                'type' => 'usage',
                'description' => $description,
            ]);

            Log::info('Credits deducted', [
                'user_id' => $lockedUser->id,
                'amount' => $amount,
                'balance_after' => $lockedUser->credits,
                'description' => $description,
            ]);

            return $transaction;
        });
    }

    /**
     * Add credits to a user with pessimistic locking.
     */
    public function addCredits(User $user, int $amount, string $type, string $description): CreditTransaction
    {
        return DB::transaction(function () use ($user, $amount, $type, $description) {
            $lockedUser = User::lockForUpdate()->find($user->id);
            $lockedUser->credits += $amount;
            $lockedUser->save();

            $transaction = CreditTransaction::create([
                'user_id' => $lockedUser->id,
                'amount' => $amount,
                'balance_after' => $lockedUser->credits,
                'type' => $type,
                'description' => $description,
            ]);

            Log::info('Credits added', [
                'user_id' => $lockedUser->id,
                'amount' => $amount,
                'balance_after' => $lockedUser->credits,
                'description' => $description,
            ]);

            return $transaction;
        });
    }
}
