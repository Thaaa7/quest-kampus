<?php

namespace App\Support;

use SessionHandlerInterface;

/**
 * Sesi PHP disimpan di tabel `sessions`, untuk hosting tanpa disk bersama (Vercel):
 * setiap permintaan bisa dilayani instance berbeda, jadi sesi berbasis file akan hilang.
 */
class DbSessionHandler implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $stmt = db()->prepare('SELECT data FROM sessions WHERE id = ?');
        $stmt->execute([$id]);

        return (string) ($stmt->fetchColumn() ?: '');
    }

    public function write(string $id, string $data): bool
    {
        $upsert = is_pgsql()
            ? 'ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, last_activity = EXCLUDED.last_activity'
            : 'ON DUPLICATE KEY UPDATE data = VALUES(data), last_activity = VALUES(last_activity)';

        return db()->prepare('INSERT INTO sessions (id, data, last_activity) VALUES (?, ?, ?) '.$upsert)
            ->execute([$id, $data, time()]);
    }

    public function destroy(string $id): bool
    {
        return db()->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $stmt = db()->prepare('DELETE FROM sessions WHERE last_activity < ?');
        $stmt->execute([time() - $max_lifetime]);

        return $stmt->rowCount();
    }
}
