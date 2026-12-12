<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class Role
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if ($user) {
            $signature = hash('sha256', $user->getAuthPassword());
            if (!$user->is_active || !hash_equals($signature, $request->session()->get('account_signature', $signature))) {
                Auth::logoutCurrentDevice();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('status', 'Silakan masuk kembali untuk melanjutkan.');
            }
        }

        if ($roles !== []) {
            abort_unless($user && in_array($user->role, $roles, true), 403);
        }

        return $next($request);
    }
}
