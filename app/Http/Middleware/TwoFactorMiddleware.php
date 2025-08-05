<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class TwoFactorMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = auth()->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Skip 2FA check for 2FA setup/verification routes
        if ($request->routeIs('two-factor.*')) {
            return $next($request);
        }

        // If user has 2FA enabled but hasn't verified in this session
        if ($user->hasTwoFactorEnabled() && !session('two_factor_verified')) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Two-factor authentication required',
                    'two_factor_required' => true
                ], 423);
            }

            return redirect()->route('two-factor.verify');
        }

        return $next($request);
    }
}