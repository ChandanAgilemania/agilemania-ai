<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckCredits
{
    public function handle(Request $request, Closure $next, int $amount = 1): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->role === User::ROLE_ADMIN) {
            return $next($request);
        }

        if (!$user->hasCredits($amount)) {
            return response()->json([
                'message' => 'Insufficient credits.',
                'credits_remaining' => $user->credits,
                'credits_required' => $amount,
            ], 403);
        }

        return $next($request);
    }
}
