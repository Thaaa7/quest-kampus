<?php

/* Pintu masuk semua permintaan web (front controller). */

use App\Support\HttpException;
use App\Support\Request;

require __DIR__.'/../app/bootstrap.php';

if (config('session_driver') === 'database') {
    session_set_save_handler(new App\Support\DbSessionHandler, true);
}
session_name('lapor_fasilitas_session');
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => str_starts_with(base_url(), 'https'),
    'use_strict_mode' => true,
]);

// Pesan flash hanya hidup untuk satu permintaan berikutnya.
$_SESSION['_flash_old'] = $_SESSION['_flash_new'] ?? [];
$_SESSION['_flash_new'] = [];

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

try {
    login_from_remember_cookie();
    require base_path('routes/web.php');
    router()->dispatch(new Request);
} catch (HttpException $e) {
    // Sertakan alasan status: Apache mengubah kode tak dikenal (419) tanpa alasan menjadi 500.
    $reasons = [403 => 'Forbidden', 404 => 'Not Found', 405 => 'Method Not Allowed', 419 => 'Page Expired'];
    header(($_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1').' '.$e->status.' '.($reasons[$e->status] ?? 'Error'), true, $e->status);
    $view = in_array($e->status, [403, 404, 419], true) ? 'errors.'.$e->status : 'errors.generic';
    echo view($view, ['status' => $e->status, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    error_log((string) $e);
    echo view('errors.generic', [
        'status' => 500,
        'message' => config('debug') ? $e->getMessage().' di '.$e->getFile().':'.$e->getLine() : 'Terjadi kesalahan pada server.',
    ]);
}
