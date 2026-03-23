<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetUserCommand extends Command
{
    protected $signature = 'user:reset {email : The email of the user to reset} {--force : Skip confirmation}';

    protected $description = 'Reset a user\'s profile, evaluations, transactions, and credits for re-testing';

    public function handle(): int
    {
        $email = $this->argument('email');
        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->error("User with email \"{$email}\" not found.");

            return self::FAILURE;
        }

        $this->info("User found: {$user->name} ({$user->email}), role: {$user->role}, credits: {$user->credits}");

        if (!$this->option('force') && !$this->confirm('This will delete ALL user-generated data (profile, evaluations, reports, transactions). Continue?')) {
            $this->info('Aborted.');

            return self::SUCCESS;
        }

        $counts = [];

        DB::transaction(function () use ($user, &$counts) {
            // 1. Evaluation cascade: cv_variants, reports, evaluation_dimensions, evaluations
            $evaluationIds = $user->evaluations()->pluck('id')->toArray();

            if (!empty($evaluationIds)) {
                $counts['cv_variants'] = DB::table('cv_variants')->whereIn('evaluation_id', $evaluationIds)->delete();
                $counts['reports'] = DB::table('reports')->whereIn('evaluation_id', $evaluationIds)->delete();
                $counts['evaluation_dimensions'] = DB::table('evaluation_dimensions')->whereIn('evaluation_id', $evaluationIds)->delete();
            }

            $counts['evaluations'] = $user->evaluations()->delete();

            // 2. Analysis cache
            $counts['analysis_cache'] = $user->analysisCaches()->delete();

            // 3. Documents (uploaded CVs)
            $counts['documents'] = $user->documents()->delete();

            // 4. LinkedIn snapshots
            $counts['linkedin_snapshots'] = $user->linkedinSnapshots()->delete();

            // 5. Credit transactions
            $counts['credit_transactions'] = $user->creditTransactions()->delete();

            // 6. User profile (resets onboarding status)
            $counts['user_profiles'] = $user->profile()->delete();

            // 7. Sanctum tokens (forces re-login)
            $counts['access_tokens'] = $user->tokens()->delete();

            // 8. Reset credits to role default
            $defaultCredits = User::TIER_CREDITS[$user->role] ?? User::DEFAULT_FREE_CREDITS;
            $user->update(['credits' => $defaultCredits]);

            $counts['credits_reset_to'] = $defaultCredits;
        });

        $this->newLine();
        $this->info('Reset complete. Deleted records:');
        $this->table(
            ['Table', 'Count'],
            collect($counts)->map(fn ($count, $table) => [$table, $count])->values()->toArray()
        );

        $this->newLine();
        $this->info("User \"{$user->email}\" has been reset. They will be routed to onboarding on next login.");

        return self::SUCCESS;
    }
}
