<?php

namespace App\Tenancy\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class RedirectCentralGuest
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('central')->check()) {
            return redirect()->route('landlord.tenants');
        }

        return $next($request);
    }
}
