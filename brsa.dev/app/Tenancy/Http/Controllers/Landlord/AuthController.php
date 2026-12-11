<?php

namespace App\Tenancy\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Authentification de l'administration centrale (guard `central`).
 * Totalement séparée des utilisateurs des tenants.
 */
class AuthController extends Controller
{
    public function show()
    {
        return view('landlord.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (! Auth::guard('central')->attempt($data)) {
            return back()
                ->withErrors(['email' => __('Identifiants centraux invalides.')])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        $admin = Auth::guard('central')->user();
        if ($admin) {
            $admin->forceFill(['last_login_at' => now()])->save();
        }

        return redirect()->intended(route('landlord.tenants'));
    }

    public function logout(Request $request)
    {
        Auth::guard('central')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landlord.login');
    }
}
