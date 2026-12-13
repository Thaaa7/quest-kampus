<?php

/*
| Uji asap (smoke test): masuk sebagai tiap peran demo, buka semua halaman,
| lalu jalankan alur lapor -> konfirmasi -> kerjakan -> selesai -> audit.
| Butuh server berjalan dan data demo (php database/setup.php).
|   php tests/smoke.php http://localhost:8000
*/

$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$failures = 0;
$run = substr((string) time(), -5); // akhiran unik agar uji bisa diulang
$jars = [];

function http(string $role, string $method, string $url, array $fields = [], bool $multipart = false): array
{
    global $base, $jars;
    $jars[$role] ??= tempnam(sys_get_temp_dir(), 'jar');
    $ch = curl_init(str_starts_with($url, 'http') ? $url : $base.$url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $jars[$role],
        CURLOPT_COOKIEFILE => $jars[$role],
        CURLOPT_CUSTOMREQUEST => $method,
    ]);
    if ($method !== 'GET') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? $fields : http_build_query($fields));
    }
    $raw = (string) curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($raw, 0, $headerSize);
    preg_match('/^Location:\s*(\S+)/mi', $headers, $m);

    return ['status' => $status, 'body' => substr($raw, $headerSize), 'location' => $m[1] ?? null, 'headers' => $headers];
}

function token(string $role, string $page): string
{
    preg_match('/name="_token" value="([^"]+)"/', http($role, 'GET', $page)['body'], $m);

    return $m[1] ?? '';
}

function check(string $label, bool $ok, string $detail = ''): void
{
    global $failures;
    echo ($ok ? '  ok   ' : '  GAGAL ').$label.($ok || $detail === '' ? '' : " -> {$detail}")."\n";
    $failures += $ok ? 0 : 1;
}

function page(string $role, string $url, int $expect = 200): string
{
    $res = http($role, 'GET', $url);
    $error = preg_match('/<h1[^>]*>Terjadi kesalahan<\/h1>\s*<p[^>]*>(.*?)<\/p>/s', $res['body'], $m) ? trim(strip_tags($m[1])) : '';
    // HTML yang ter-escape (mis. "&lt;nav") berarti komponen dicetak sebagai teks.
    $escaped = preg_match('/&lt;(nav|div|svg|span|a) /', $res['body']) ? 'HTML tampil sebagai teks' : '';
    check("[{$role}] GET {$url}", $res['status'] === $expect && $error === '' && $escaped === '', "HTTP {$res['status']} {$error}{$escaped}");

    return $res['body'];
}

function login(string $role, string $identifier): void
{
    $res = http($role, 'POST', '/masuk', ['_token' => token($role, '/masuk'), 'identifier' => $identifier, 'password' => 'laporfasilitas']);
    check("[{$role}] login {$identifier}", $res['status'] === 302 && ! str_ends_with((string) $res['location'], '/masuk'), (string) $res['location']);
}

echo "Halaman publik\n";
page('tamu', '/masuk');
page('tamu', '/verifikasi');
page('tamu', '/verifikasi/LFK-X-0000-000000');
$res = http('tamu', 'GET', '/beranda');
check('[tamu] /beranda dialihkan ke login', $res['status'] === 302 && str_ends_with((string) $res['location'], '/masuk'));
$res = http('tamu', 'POST', '/masuk', ['identifier' => 'x', 'password' => 'y']);
check('[tamu] POST tanpa token CSRF ditolak 419', $res['status'] === 419);

echo "Mahasiswa\n";
login('mhs', '2210001');
$home = page('mhs', '/beranda');
foreach (['/laporan', '/laporan?status=selesai&q=AC', '/laporan-saya', '/laporan-saya?tab=selesai', '/laporan-saya?tab=ditolak', '/profil', '/pindai', '/lapor', '/gedung/1', '/ruangan/1', '/laporan?page=2'] as $u) {
    page('mhs', $u);
}
page('mhs', '/teknisi', 403);
page('mhs', '/admin/statistik', 403);
preg_match('#/laporan/(LP-[\d-]+)#', $home, $m);
$number = $m[1] ?? null;
check('nomor laporan ditemukan di beranda', $number !== null);
page('mhs', "/laporan/{$number}");
$csv = http('mhs', 'GET', '/ekspor/laporan/csv');
check('[mhs] unduh CSV', $csv['status'] === 200 && str_contains($csv['headers'], 'text/csv'));
$pdf = http('mhs', 'GET', '/ekspor/laporan/pdf?periode=30');
check('[mhs] unduh PDF rekap', $pdf['status'] === 200 && str_starts_with($pdf['body'], '%PDF'));
$pdf = http('mhs', 'GET', "/laporan/{$number}/surat");
check('[mhs] unduh surat laporan tunggal', $pdf['status'] === 200 && str_starts_with($pdf['body'], '%PDF'));
$pdf = http('mhs', 'GET', '/ekspor/surat?periode=30&cakupan=selesai');
check('[mhs] unduh surat rekap berkop', $pdf['status'] === 200 && str_starts_with($pdf['body'], '%PDF'));

// Lapor kerusakan baru di ruangan 2 dengan foto PNG kecil.
$png = tempnam(sys_get_temp_dir(), 'png').'.png';
$img = imagecreatetruecolor(40, 30);
imagepng($img, $png);
$res = http('mhs', 'POST', '/lapor', [
    '_token' => token('mhs', '/lapor'), 'room_id' => '2', 'category' => 'lainnya', 'force_new' => 'lainnya',
    'description' => 'Uji asap: kipas angin rusak', 'photo' => new CURLFile($png, 'image/png', 'foto.png'),
], true);
check('[mhs] buat laporan baru', $res['status'] === 302 && str_contains((string) $res['location'], '/laporan/LP-'), (string) $res['location']);
$newNumber = basename((string) $res['location']);
$show = page('mhs', "/laporan/{$newNumber}");
check('[mhs] laporan baru tampil', str_contains($show, 'Uji asap: kipas angin rusak'));
$photo = http('mhs', 'GET', "/foto/{$newNumber}/before");
check('[mhs] foto laporan terkirim', $photo['status'] === 200 && str_contains($photo['headers'], 'image/png'));

// Validasi: tanpa foto harus kembali dengan pesan error.
$res = http('mhs', 'POST', '/lapor', ['_token' => token('mhs', '/lapor'), 'room_id' => '2', 'category' => 'ac', 'description' => '']);
check('[mhs] validasi gagal kembali ke form', $res['status'] === 302);
$form = page('mhs', '/lapor');
check('[mhs] pesan validasi tampil', str_contains($form, 'Ambil atau unggah foto kerusakan terlebih dahulu.'));

echo "Mahasiswa kedua mengonfirmasi\n";
login('mhs2', '2210005');
page('mhs2', "/laporan/{$newNumber}/konfirmasi");
$res = http('mhs2', 'POST', "/laporan/{$newNumber}/konfirmasi", ['_token' => token('mhs2', "/laporan/{$newNumber}/konfirmasi")]);
check('[mhs2] konfirmasi laporan', $res['status'] === 302);
check('[mhs2] pesan konfirmasi tampil', str_contains(page('mhs2', "/laporan/{$newNumber}/konfirmasi"), 'Konfirmasi Anda telah dicatat'));

echo "Teknisi\n";
login('tkn', 'TKN001');
foreach (['/teknisi', '/teknisi?tab=sedang_dikerjakan', '/teknisi?tab=selesai', '/teknisi?tab=ditolak', '/teknisi?prioritas=mendesak&q=AC', '/teknisi/denah', '/teknisi/denah?gedung=semua&lantai=1', '/teknisi/denah?gedung=3&lantai=2', "/teknisi/laporan/{$newNumber}"] as $u) {
    page('tkn', $u);
}
$img = http('tkn', 'GET', '/teknisi/denah/bawaan/2');
check('[tkn] gambar denah bawaan', $img['status'] === 200 && str_contains($img['headers'], 'image/png'));
$res = http('tkn', 'POST', "/teknisi/laporan/{$newNumber}/mulai", ['_token' => token('tkn', "/teknisi/laporan/{$newNumber}")]);
check('[tkn] mulai kerjakan', $res['status'] === 302);
$res = http('tkn', 'POST', "/teknisi/laporan/{$newNumber}/selesai", [
    '_token' => token('tkn', "/teknisi/laporan/{$newNumber}"), 'technician_note' => 'Diganti baru',
    'photo_after' => new CURLFile($png, 'image/png', 'after.png'),
], true);
check('[tkn] selesaikan dengan foto after', $res['status'] === 302);
check('[tkn] status selesai', str_contains(page('tkn', "/teknisi/laporan/{$newNumber}"), "selesai diperbaiki"));
$csv = http('tkn', 'GET', '/ekspor/laporan/csv?cakupan=ditolak');
check('[tkn] CSV staf memuat nomor tiket', str_contains($csv['body'], 'Nomor Tiket'));

echo "Admin\n";
login('adm', 'ADM001');
foreach (['/admin/statistik', '/admin/statistik?periode=7', '/admin/laporan', '/admin/laporan?tab=aktif', '/admin/laporan?tab=selesai', '/admin/akun', '/admin/akun?page=2', '/admin/akun?peran=teknisi&status=aktif&q=Budi', '/admin/akun/1/ubah', '/admin/gedung', '/admin/ruangan', '/admin/ruangan?gedung=2&q=lab', '/admin/ruangan/1/ubah', '/admin/denah', '/admin/denah?gedung=semua&lantai=1&mode=edit', '/admin/denah?gedung=3&status=belum_cetak', '/admin/denah?ruang=5'] as $u) {
    page('adm', $u);
}
$res = http('adm', 'POST', '/admin/gedung', ['_token' => token('adm', '/admin/gedung'), 'code' => "z{$run}", 'name' => "Gedung Uji {$run}"]);
check('[adm] tambah gedung', $res['status'] === 302 && str_contains(page('adm', '/admin/gedung'), "Gedung Uji {$run}"));
$res = http('adm', 'POST', '/admin/gedung', ['_token' => token('adm', '/admin/gedung'), 'code' => "Z{$run}", 'name' => 'Duplikat']);
check('[adm] kode gedung duplikat ditolak', str_contains(page('adm', '/admin/gedung'), "Kode gedung Z{$run} sudah dipakai."));
$res = http('adm', 'POST', '/admin/ruangan', ['_token' => token('adm', '/admin/ruangan'), 'building_id' => '1', 'code' => "ftk.uji.{$run}", 'name' => 'Ruang Uji', 'floor' => '1']);
check('[adm] tambah ruangan', $res['status'] === 302 && str_contains((string) $res['location'], 'ruang='), (string) $res['location']);
$print = http('adm', 'POST', '/admin/ruangan/cetak', ['_token' => token('adm', '/admin/ruangan'), 'rooms' => ['1', '2']]);
check('[adm] cetak stiker QR', $print['status'] === 200 && substr_count($print['body'], '<svg') >= 2);
$res = http('adm', 'POST', '/admin/akun', ['_token' => token('adm', '/admin/akun'), 'name' => 'Uji Akun', 'identifier' => "uji{$run}", 'role' => 'teknisi', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);
check('[adm] buat akun', $res['status'] === 302 && str_contains(page('adm', "/admin/akun?q=UJI{$run}"), 'Uji Akun'));
$res = http('adm', 'POST', "/admin/laporan/{$number}/tolak", ['_token' => token('adm', '/admin/laporan'), 'reason' => 'Duplikat dari laporan lain', 'tab' => 'aktif']);
check('[adm] tolak laporan', $res['status'] === 302);
$res = http('adm', 'POST', "/admin/laporan/{$number}/pulihkan", ['_token' => token('adm', '/admin/laporan'), 'audit_note' => 'Salah tolak']);
check('[adm] pulihkan laporan', $res['status'] === 302 && str_contains((string) $res['location'], 'tab=aktif'));
$res = http('adm', 'POST', '/admin/denah/pin/1', ['_token' => token('adm', '/admin/denah'), 'qr_pin_x' => '10.5', 'qr_pin_y' => '20', 'qr_location_note' => 'Uji pin']);
check('[adm] simpan pin denah', $res['status'] === 302);
$res = http('adm', 'POST', '/admin/denah/pin/1', ['_token' => token('adm', '/admin/denah'), '_method' => 'DELETE']);
check('[adm] hapus pin (method spoofing DELETE)', $res['status'] === 302);

echo "\nMahasiswa demo 2210002 klaim sertifikat\n";
login('mhs3', '2210002');
$res = http('mhs3', 'POST', '/sertifikat/madya/klaim', ['_token' => token('mhs3', '/profil')]);
$profile = page('mhs3', '/profil');
check('[mhs3] klaim e-sertifikat madya', str_contains($profile, 'LFK-M-'), 'tidak ada nomor seri');
if (preg_match('#/sertifikat/(LFK-M-[\d-]+)/pdf#', $profile, $m)) {
    $pdf = http('mhs3', 'GET', "/sertifikat/{$m[1]}/pdf");
    check('[mhs3] unduh PDF sertifikat', $pdf['status'] === 200 && str_starts_with($pdf['body'], '%PDF'));
    page('tamu', "/verifikasi/{$m[1]}");
}

$res = http('mhs', 'POST', '/keluar', ['_token' => token('mhs', '/beranda')]);
check('[mhs] keluar', $res['status'] === 302 && http('mhs', 'GET', '/beranda')['status'] === 302);

echo $failures ? "\n{$failures} pemeriksaan GAGAL\n" : "\nSemua pemeriksaan lolos\n";
exit($failures ? 1 : 0);
