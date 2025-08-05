<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TenantMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Set tenant context in session
            session(['tenant_company_id' => $user->company_id]);

            // Add company context to all database queries
            config(['tenant.company_id' => $user->company_id]);
        }

        return $next($request);
    }
}