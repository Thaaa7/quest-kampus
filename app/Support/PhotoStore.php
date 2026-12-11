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

        $stmt = db()->prepare(
            'INSERT INTO photos (path, mime, size, data, created_at, updated_at) VALUES (?, ?, ?, ?, NOW(), NOW())
             ON DUPLICATE KEY UPDATE mime = VALUES(mime), size = VALUES(size), data = VALUES(data), updated_at = NOW()'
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

    /** Kirim foto ke browser lalu berhenti, atau 404 bila tidak ada. */
    public static function send(?string $path): never
    {
        if (! $path) {
            abort(404);
        }

        $stmt = db()->prepare('SELECT mime, size, data FROM photos WHERE path = ?');
        $stmt->execute([$path]);
        if ($photo = $stmt->fetch()) {
            self::output(base64_decode($photo['data']), $photo['mime']);
        }

        $full = self::diskPath($path);
        if (is_file($full)) {
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($full) ?: 'application/octet-stream';
            if ($mime === 'image/svg' || str_ends_with($path, '.svg')) {
                $mime = 'image/svg+xml';
            }
            self::output((string) file_get_contents($full), $mime);
        }

        abort(404);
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
