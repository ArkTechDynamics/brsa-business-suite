<?php

namespace App\Http\Middleware;

use Closure;
use Auth;

class Active
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (Auth::check() && Auth::user()->is_active && !Auth::user()->is_deleted) {
            return $next($request);
        }

        if (Auth::check()) {
            // Compte désactivé/supprimé : terminer réellement la session.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')
                ->withErrors(['name' => 'Session terminée : ce compte est désactivé.']);
        }

        return redirect('/login');
    }
}
