<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserCreditsRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Resources\UserResource;
use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::orderBy('created_at', 'desc')->paginate(20);

        return response()->json([
            'users' => UserResource::collection($users),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($user),
            'recent_transactions' => $user->creditTransactions()
                ->orderBy('created_at', 'desc')
                ->take(20)
                ->get(),
        ]);
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        $oldRole = $user->role;
        $newRole = $request->validated()['role'];

        $user->update(['role' => $newRole]);

        $tierCredits = User::TIER_CREDITS;
        $oldTierCredits = $tierCredits[$oldRole] ?? 0;
        $newTierCredits = $tierCredits[$newRole] ?? 0;

        if ($newTierCredits > $oldTierCredits && $newRole !== User::ROLE_ADMIN) {
            $user->update(['credits' => $newTierCredits]);

            CreditTransaction::create([
                'user_id' => $user->id,
                'amount' => $newTierCredits - $oldTierCredits,
                'balance_after' => $newTierCredits,
                'type' => 'upgrade',
                'description' => "Upgraded from {$oldRole} to {$newRole}",
                'admin_id' => auth()->id(),
            ]);
        }

        return response()->json([
            'message' => "User role updated to {$newRole}.",
            'user' => new UserResource($user->fresh()),
        ]);
    }

    public function updateCredits(UpdateUserCreditsRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();
        $oldCredits = $user->credits;
        $newCredits = $validated['credits'];

        $user->update(['credits' => $newCredits]);

        CreditTransaction::create([
            'user_id' => $user->id,
            'amount' => $newCredits - $oldCredits,
            'balance_after' => $newCredits,
            'type' => 'admin_grant',
            'description' => $validated['description'] ?? 'Admin credit adjustment',
            'admin_id' => auth()->id(),
        ]);

        return response()->json([
            'message' => "User credits updated to {$newCredits}.",
            'user' => new UserResource($user->fresh()),
        ]);
    }

    public function stats(): JsonResponse
    {
        return response()->json([
            'total_users' => User::count(),
            'users_by_role' => [
                'free' => User::where('role', User::ROLE_FREE)->count(),
                'pro' => User::where('role', User::ROLE_PRO)->count(),
                'pro_plus' => User::where('role', User::ROLE_PRO_PLUS)->count(),
                'elite' => User::where('role', User::ROLE_ELITE)->count(),
                'admin' => User::where('role', User::ROLE_ADMIN)->count(),
            ],
            'total_credits_in_circulation' => User::sum('credits'),
            'users_with_oauth' => User::whereNotNull('provider')->count(),
            'recent_signups' => User::where('created_at', '>=', now()->subDays(7))->count(),
        ]);
    }
}
