<?php

namespace App\Controllers;

use App\Models\User;
use App\Support\Request;
use App\Support\Validator;

class AuthController
{
    public function show(Request $request): string
    {
        return view('auth.login');
    }

    public function login(Request $request): never
    {
        $data = Validator::validate([
            'identifier' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ], [], ['identifier' => 'NIM atau NIP', 'password' => 'kata sandi']);

        // Batas percobaan per akun dan per IP: mahasiswa satu kampus sering lewat IP publik yang sama.
        $throttleKey = strtolower((string) $data['identifier']).'|'.$request->ip();
        if ($this->tooManyAttempts($throttleKey)) {
            $this->fail('identifier', 'Terlalu banyak percobaan masuk. Coba lagi dalam 1 menit.', $data['identifier']);
        }

        $user = User::first('UPPER(identifier) = UPPER(?)', [$data['identifier']]);
        if (! $user || ! password_verify($data['password'], $user->password)) {
            $this->hit($throttleKey);
            $this->fail('password', 'NIM/NIP atau kata sandi salah. Silakan coba lagi.', $data['identifier']);
        }

        if (! $user->is_active) {
            $this->fail('identifier', 'Akun Anda sedang dinonaktifkan. Hubungi admin fasilitas kampus.', $data['identifier']);
        }

        $this->clear($throttleKey);
        login($user, $request->boolean('remember'));

        // Jika sebelumnya membuka QR ruangan sebelum login, arahkan kembali ke sana.
        $intended = $_SESSION['url_intended'] ?? null;
        unset($_SESSION['url_intended']);
        redirect($intended ?: $user->homeRoute());
    }

    public function logout(Request $request): never
    {
        logout();
        redirect(route('login'));
    }

    private function fail(string $field, string $message, string $identifier): never
    {
        $_SESSION['_flash_new']['_errors']['default'][$field] = [$message];
        $_SESSION['_flash_new']['_old_input'] = ['identifier' => $identifier];
        redirect(route('login'));
    }

    private function throttleFile(string $key): string
    {
        $dir = storage_path('throttle');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir.'/'.sha1($key).'.json';
    }

    private function tooManyAttempts(string $key): bool
    {
        $file = $this->throttleFile($key);
        $state = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return $state && $state['until'] > time() && $state['hits'] >= config('login_attempts_per_minute');
    }

    private function hit(string $key): void
    {
        $file = $this->throttleFile($key);
        $state = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (! $state || $state['until'] <= time()) {
            $state = ['hits' => 0, 'until' => time() + 60];
        }
        $state['hits']++;
        file_put_contents($file, json_encode($state), LOCK_EX);
    }

    private function clear(string $key): void
    {
        @unlink($this->throttleFile($key));
    }
}
