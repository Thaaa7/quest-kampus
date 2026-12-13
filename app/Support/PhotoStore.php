<?php

namespace App\Support;

/**
 * Tempat foto laporan disimpan: disk lokal (storage/app/private) atau tabel photos.
 * Saat dibaca, database dicek dulu lalu disk, jadi foto lama tetap tampil
 * kalau mode penyimpanannya diganti.
 */
class PhotoStore
{
    private const HEADERS = [
        'Cache-Control: private, max-age=86400',
        'X-Content-Type-Options: nosniff',
        "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'",
    ];

    public static function usesDatabase(): bool
    {
        return config('photo_store') === 'database';
    }

    public static function store(UploadedFile $file, string $folder = 'reports'): string
    {
        $path = $folder.'/'.$file->hashName();
        self::put($path, $file->contents(), $file->mime());

        return $path;
    }

    public static function put(string $path, string $contents, string $mime): void
    {
        if (! self::usesDatabase()) {
            $full = self::diskPath($path);
            if (! is_dir(dirname($full))) {
                mkdir(dirname($full), 0775, true);
            }
            file_put_contents($full, $contents);

            return;
        }

        $upsert = is_pgsql()
            ? 'ON CONFLICT (path) DO UPDATE SET mime = EXCLUDED.mime, size = EXCLUDED.size, data = EXCLUDED.data, updated_at = NOW()'
            : 'ON DUPLICATE KEY UPDATE mime = VALUES(mime), size = VALUES(size), data = VALUES(data), updated_at = NOW()';
        $stmt = db()->prepare(
            'INSERT INTO photos (path, mime, size, data, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW()) '.$upsert
        );
        $stmt->execute([$path, $mime, strlen($contents), base64_encode($contents)]);
    }

    private static function diskPath(string $path): string
    {
        // Tolak path yang keluar dari folder penyimpanan.
        if (str_contains($path, '..')) {
            abort(404);
        }

        return storage_path('app/private/'.$path);
    }

    /** @return array{0: string, 1: string}|null isi file dan tipe MIME, atau null bila tidak ada. */
    public static function read(?string $path): ?array
    {
        if (! $path) {
            return null;
        }

        $stmt = db()->prepare('SELECT mime, data FROM photos WHERE path = ?');
        $stmt->execute([$path]);
        if ($photo = $stmt->fetch()) {
            return [base64_decode($photo['data']), $photo['mime']];
        }

        $full = self::diskPath($path);
        if (! is_file($full)) {
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($full) ?: 'application/octet-stream';
        if ($mime === 'image/svg' || str_ends_with($path, '.svg')) {
            $mime = 'image/svg+xml';
        }

        return [(string) file_get_contents($full), $mime];
    }

    /**
     * Foto sebagai data URI untuk PDF. Foto besar dikecilkan (maks. $maxSide piksel)
     * dan WEBP diubah ke JPEG agar dompdf bisa membacanya dan PDF tidak membengkak.
     */
    public static function dataUri(?string $path, int $maxSide = 700): ?string
    {
        $photo = self::read($path);
        if (! $photo) {
            return null;
        }
        [$bytes, $mime] = $photo;

        if ($mime !== 'image/svg+xml' && function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($bytes))) {
            [$w, $h] = [imagesx($img), imagesy($img)];
            $scale = min(1, $maxSide / max($w, $h));
            if ($scale < 1 || $mime === 'image/webp') {
                $resized = imagescale($img, max(1, (int) ($w * $scale)), max(1, (int) ($h * $scale)));
                ob_start();
                imagejpeg($resized, null, 82);
                [$bytes, $mime] = [(string) ob_get_clean(), 'image/jpeg'];
            }
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    /** Kirim foto ke browser lalu berhenti, atau 404 bila tidak ada. */
    public static function send(?string $path): never
    {
        $photo = self::read($path);
        if (! $photo) {
            abort(404);
        }
        self::output($photo[0], $photo[1]);
    }

    private static function output(string $bytes, string $mime): never
    {
        foreach (self::HEADERS as $header) {
            header($header);
        }
        header('Content-Type: '.$mime);
        header('Content-Length: '.strlen($bytes));
        echo $bytes;
        exit;
    }
}
