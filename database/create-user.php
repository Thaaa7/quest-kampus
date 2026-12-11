<?php

/*
| Buat atau perbarui akun dari terminal.
|   php database/create-user.php <NIM/NIP> "<Nama>" [mahasiswa|teknisi|admin] [--faculty=...] [--password=...]
*/

use App\Models\User;

require __DIR__.'/../app/bootstrap.php';

$args = array_values(array_filter(array_slice($argv, 1), fn ($a) => ! str_starts_with($a, '--')));
$options = [];
foreach (array_slice($argv, 1) as $arg) {
    if (preg_match('/^--(\w+)=(.*)$/', $arg, $m)) {
        $options[$m[1]] = $m[2];
    }
}

[$identifier, $name, $role] = array_pad($args, 3, null);
$role ??= User::MAHASISWA;
if (! $identifier || ! $name) {
    exit("Cara pakai: php database/create-user.php <NIM/NIP> \"<Nama>\" [mahasiswa|teknisi|admin] [--faculty=...] [--password=...]\n");
}
if (! in_array($role, [User::MAHASISWA, User::TEKNISI, User::ADMIN], true)) {
    exit("Peran harus mahasiswa, teknisi, atau admin.\n");
}

$password = $options['password'] ?? null;
if (! $password) {
    echo 'Kata sandi: ';
    $password = trim((string) fgets(STDIN));
}
if ($password === '') {
    exit("Kata sandi wajib diisi.\n");
}

$user = User::first('identifier = ?', [$identifier]) ?? new User;
$user->forceFill([
    'identifier' => $identifier,
    'name' => $name,
    'role' => $role,
    'faculty' => $options['faculty'] ?? null,
    'is_active' => true,
    'password' => $password,
])->save();

echo "Akun {$user->identifier} ({$user->roleLabel()}) tersimpan.\n";
