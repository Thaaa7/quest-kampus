<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['identifier' => 'Akun Anda dinonaktifkan. Hubungi admin fasilitas kampus.']);
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Halaman ini bukan untuk peran Anda.');
        }

        return $next($request);
    }
}
