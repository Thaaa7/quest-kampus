<?php

/*
| Siapkan database: buat tabel (database/schema.sql) lalu isi data demo bila belum ada akun.
| Jalankan dari folder proyek:  php database/setup.php
| Tambahkan --fresh untuk menghapus semua tabel dulu (SEMUA DATA HILANG).
*/

require __DIR__.'/../app/bootstrap.php';

$c = config('db');
try {
    $server = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['username'], $c['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $server->exec("CREATE DATABASE IF NOT EXISTS `{$c['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
} catch (PDOException $e) {
    exit("Gagal terhubung ke MySQL: {$e->getMessage()}\nPeriksa bagian 'db' di config/config.php.\n");
}

if (in_array('--fresh', $argv, true)) {
    db()->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach (['floor_plans', 'photos', 'certificates', 'report_confirmations', 'reports', 'rooms', 'buildings', 'users'] as $table) {
        db()->exec("DROP TABLE IF EXISTS `{$table}`");
    }
    db()->exec('SET FOREIGN_KEY_CHECKS = 1');
    echo "Semua tabel dihapus.\n";
}

foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__.'/schema.sql')))) as $statement) {
    db()->exec($statement);
}
echo "Tabel siap di database {$c['database']}.\n";

if (App\Models\User::count() > 0) {
    echo "Database sudah berisi akun, data demo tidak ditambahkan lagi.\n";
    exit(0);
}

require __DIR__.'/seed.php';
seed_demo_data();
echo "Data demo dibuat. Semua akun demo memakai kata sandi: laporfasilitas\n";
echo "Contoh: ADM001 (admin), TKN001 (teknisi), 2210001 (mahasiswa).\n";
