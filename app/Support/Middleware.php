<?php

namespace App\Support;

/** Pemeriksaan sebelum controller: guest, auth, dan role:peran1,peran2. */
class Middleware
{
    public static function handle(string $name, Request $request): void
    {
        [$name, $args] = array_pad(explode(':', $name, 2), 2, '');
        $user = $request->user();

        switch ($name) {
            case 'guest':
                if ($user) {
                    redirect($user->homeRoute());
                }
                break;

            case 'auth':
                if (! $user) {
                    if ($request->method() === 'GET') {
                        $_SESSION['url_intended'] = current_url();
                    }
                    redirect(route('login'));
                }
                break;

            case 'role':
                if (! $user->is_active) {
                    logout();
                    $_SESSION['_flash_new']['_errors']['default']['identifier'] = ['Akun Anda dinonaktifkan. Hubungi admin fasilitas kampus.'];
                    redirect(route('login'));
                }
                if (! in_array($user->role, explode(',', $args), true)) {
                    abort(403, 'Halaman ini bukan untuk peran Anda.');
                }
                break;

            default:
                throw new \LogicException("Middleware {$name} tidak dikenal.");
        }
    }
}
