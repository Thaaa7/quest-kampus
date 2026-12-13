<?php

/*
| Fungsi bantu global untuk aplikasi PHP native ini: konfigurasi, database,
| URL & rute, sesi, autentikasi, CSRF, validasi error, dan tampilan (view).
*/

use App\Models\User;
use App\Support\ErrorBag;
use App\Support\Router;
use App\Support\View;

const BASE_PATH = __DIR__.'/..';

function base_path(string $path = ''): string
{
    return BASE_PATH.($path === '' ? '' : '/'.ltrim($path, '/'));
}

function resource_path(string $path = ''): string
{
    return base_path('resources/'.ltrim($path, '/'));
}

function storage_path(string $path = ''): string
{
    return base_path('storage/'.ltrim($path, '/'));
}

function public_path(string $path = ''): string
{
    return base_path('public/'.ltrim($path, '/'));
}

/** Baca config/config.php dengan notasi titik, mis. config('urgent.threshold'). */
function config(string $key, mixed $default = null): mixed
{
    static $config;
    $config ??= require base_path('config/config.php');

    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (! is_array($value) || ! array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }

    return $value;
}

function db(): PDO
{
    static $pdo;
    if (! $pdo) {
        $c = config('db');
        $dsn = $c['driver'] === 'pgsql'
            ? "pgsql:host={$c['host']};port={$c['port']};dbname={$c['database']}".($c['sslmode'] ? ";sslmode={$c['sslmode']}" : '')
            : "mysql:host={$c['host']};port={$c['port']};dbname={$c['database']};charset=utf8mb4";
        $pdo = new PDO(
            $dsn,
            $c['username'],
            $c['password'],
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );
        if ($c['driver'] === 'pgsql' && $c['schema'] !== '') {
            $pdo->exec('SET search_path TO '.quote_ident($c['schema']));
        }
    }

    return $pdo;
}

function is_pgsql(): bool
{
    return config('db.driver') === 'pgsql';
}

/** Nama tabel/kolom dalam kutip sesuai database: `kolom` (MySQL) atau "kolom" (PostgreSQL). */
function quote_ident(string $name): string
{
    return is_pgsql() ? '"'.$name.'"' : '`'.$name.'`';
}

/** Operator pencarian teks tanpa membedakan huruf besar/kecil. */
function like(): string
{
    return is_pgsql() ? 'ILIKE' : 'LIKE';
}

/** Jalankan fungsi di dalam transaksi database. */
function transaction(callable $fn): mixed
{
    $pdo = db();
    if ($pdo->inTransaction()) {
        return $fn();
    }
    $pdo->beginTransaction();
    try {
        $result = $fn();
        $pdo->commit();

        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now(): DateTimeImmutable
{
    return new DateTimeImmutable;
}

function today(): DateTimeImmutable
{
    return new DateTimeImmutable('today');
}

/** Selisih detik absolut antara dua waktu (pengganti Carbon diffInSeconds). */
function seconds_between(DateTimeInterface $a, ?DateTimeInterface $b = null): int
{
    return abs(($b ?? now())->getTimestamp() - $a->getTimestamp());
}

function median(array $values): ?float
{
    if (! $values) {
        return null;
    }
    sort($values);
    $n = count($values);
    $mid = intdiv($n, 2);

    return $n % 2 ? (float) $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
}

// ---------------------------------------------------------------- URL & rute

/** Alamat dasar aplikasi, mis. http://quest-kampus.test atau http://localhost/app/public */
function base_url(): string
{
    static $base;
    if ($base === null) {
        $configured = rtrim((string) config('url'), '/');
        if ($configured !== '') {
            $base = $configured;
        } else {
            $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            // Diakses lewat .htaccess di folder proyek (tanpa /public di URL): pakai alamat tanpa /public.
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            if (str_ends_with($dir, '/public') && $uri !== $dir && ! str_starts_with($uri, $dir.'/')) {
                $dir = substr($dir, 0, -strlen('/public'));
            }
            $base = ($https ? 'https' : 'http').'://'.$host.$dir;
        }
    }

    return $base;
}

function url(string $path = ''): string
{
    return base_url().'/'.ltrim($path, '/');
}

function asset(string $path): string
{
    $file = public_path($path);

    return url($path).(is_file($file) ? '?v='.filemtime($file) : '');
}

function router(): Router
{
    static $router;

    return $router ??= new Router;
}

function route(string $name, mixed $params = []): string
{
    return router()->url($name, $params);
}

function current_url(): string
{
    return base_url().router()->currentPath().(($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?'.$_SERVER['QUERY_STRING'] : '');
}

/** Alihkan ke $url, opsional sambil menitipkan pesan flash (status, error, ...). */
function redirect(string $url, array $flash = []): never
{
    foreach ($flash as $key => $value) {
        flash($key, $value);
    }
    header('Location: '.$url, true, 302);
    exit;
}

function back(array $flash = []): never
{
    $referer = $_SERVER['HTTP_REFERER'] ?? '';
    // Hanya kembali ke halaman di aplikasi ini.
    $target = $_SESSION['_previous_url'] ?? (str_starts_with($referer, base_url()) ? $referer : url('/'));
    redirect($target, $flash);
}

function abort(int $code, string $message = ''): never
{
    throw new App\Support\HttpException($code, $message);
}

// ---------------------------------------------------------------- sesi & flash

function flash(string $key, mixed $value): void
{
    $_SESSION['_flash_new'][$key] = $value;
}

/** Ambil nilai sesi atau pesan flash dari permintaan sebelumnya. */
function session(string $key, mixed $default = null): mixed
{
    return $_SESSION['_flash_old'][$key] ?? $_SESSION[$key] ?? $default;
}

/** Nilai input lama setelah validasi gagal. */
function old(string $key, mixed $default = null): mixed
{
    $old = $_SESSION['_flash_old']['_old_input'] ?? [];

    return array_key_exists($key, $old) ? $old[$key] : $default;
}

function errors(): ErrorBag
{
    static $bag;

    return $bag ??= new ErrorBag($_SESSION['_flash_old']['_errors'] ?? []);
}

function request(?string $key = null, mixed $default = null): mixed
{
    $all = $_POST + $_GET;
    if ($key === null) {
        return $all;
    }

    return $all[$key] ?? $default;
}

// ---------------------------------------------------------------- autentikasi

function auth(): ?User
{
    // User::find menyimpan hasil per permintaan, jadi ini tidak mengulang query.
    return isset($_SESSION['user_id']) ? User::find((int) $_SESSION['user_id']) : null;
}

function login(User $user, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user->id;
    unset($_SESSION['_csrf']);

    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $user->forceFill(['remember_token' => hash('sha256', $token)])->save();
        setcookie('remember', $user->id.'|'.$token, [
            'expires' => time() + 60 * 60 * 24 * 30,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => str_starts_with(base_url(), 'https'),
        ]);
    }
}

function logout(): void
{
    if ($user = auth()) {
        $user->forceFill(['remember_token' => null])->save();
    }
    setcookie('remember', '', ['expires' => time() - 3600, 'path' => '/']);
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Masuk otomatis dari cookie "ingat saya". */
function login_from_remember_cookie(): void
{
    if (isset($_SESSION['user_id']) || empty($_COOKIE['remember'])) {
        return;
    }
    [$id, $token] = array_pad(explode('|', (string) $_COOKIE['remember'], 2), 2, '');
    $user = ctype_digit($id) ? User::find((int) $id) : null;
    if ($user && $user->remember_token && hash_equals($user->remember_token, hash('sha256', $token)) && $user->is_active) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user->id;
    }
}

// ---------------------------------------------------------------- CSRF

function csrf_token(): string
{
    return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="'.e(csrf_token()).'">';
}

function method_field(string $method): string
{
    return '<input type="hidden" name="_method" value="'.e(strtoupper($method)).'">';
}

// ---------------------------------------------------------------- tampilan

function view(string $name, array $data = []): string
{
    return View::render($name, $data);
}

/** Gabungkan kelas CSS bersyarat: cls(['a', 'b' => $kondisi]). */
function cls(array $classes): string
{
    $out = [];
    foreach ($classes as $key => $value) {
        if (is_int($key)) {
            if ($value !== null && $value !== '' && $value !== false) {
                $out[] = $value;
            }
        } elseif ($value) {
            $out[] = $key;
        }
    }

    return implode(' ', $out);
}

function icon(string $name, bool $fill = false, string $class = 'h-6 w-6'): string
{
    return App\Support\Icon::svg($name, $fill, $class);
}

function component(string $name, array $props = []): string
{
    return View::component($name, $props);
}

function component_open(string $name, array $props = []): void
{
    View::open($name, $props);
}

function component_close(): void
{
    echo View::close();
}

function slot(string $name): void
{
    View::startSlot($name);
}

function endslot(): void
{
    View::endSlot();
}

function json_attr(mixed $value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}
