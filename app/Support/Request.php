<?php

namespace App\Support;

use App\Models\User;

/** Pembungkus kecil $_GET, $_POST, dan $_FILES. */
class Request
{
    public function user(): ?User
    {
        return auth();
    }

    public function method(): string
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if ($method === 'POST' && isset($_POST['_method'])) {
            $spoofed = strtoupper((string) $_POST['_method']);
            if (in_array($spoofed, ['PUT', 'PATCH', 'DELETE'], true)) {
                return $spoofed;
            }
        }

        return $method;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $_GET : ($_GET[$key] ?? $default);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function all(): array
    {
        return $_POST + $_GET;
    }

    public function merge(array $values): void
    {
        foreach ($values as $key => $value) {
            $_POST[$key] = $value;
        }
    }

    public function integer(string $key, int $default = 0): int
    {
        $value = $this->input($key);

        return is_scalar($value) && $value !== '' ? (int) $value : $default;
    }

    public function boolean(string $key): bool
    {
        return filter_var($this->input($key, false), FILTER_VALIDATE_BOOLEAN);
    }

    public function filled(string $key): bool
    {
        $value = $this->input($key);

        return is_array($value) ? $value !== [] : trim((string) $value) !== '';
    }

    public function file(string $key): ?UploadedFile
    {
        $file = $_FILES[$key] ?? null;
        if (! is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE || is_array($file['name'])) {
            return null;
        }

        return new UploadedFile($file);
    }

    public function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
