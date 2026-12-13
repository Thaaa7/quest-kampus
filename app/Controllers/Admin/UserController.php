<?php

namespace App\Controllers\Admin;

use App\Models\User;
use App\Support\Paginator;
use App\Support\Request;
use App\Support\Validator;

class UserController
{
    private const ROLES = [
        User::MAHASISWA => 'Pelapor (Mahasiswa/Sivitas)',
        User::TEKNISI => 'Teknisi Sarpras',
        User::ADMIN => 'Admin Kampus',
    ];

    private const MESSAGES = [
        'faculty.required' => 'Fakultas wajib diisi untuk peran Pelapor.',
        'password.min' => 'Kata sandi minimal 8 karakter.',
        'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
    ];

    private const ATTRIBUTES = [
        'name' => 'nama lengkap',
        'identifier' => 'NIM / NIP',
        'role' => 'peran',
        'faculty' => 'fakultas / unit',
        'password' => 'kata sandi',
    ];

    public function index(Request $request): string
    {
        $search = trim((string) $request->query('q', ''));
        $role = array_key_exists((string) $request->query('peran'), self::ROLES) ? $request->query('peran') : null;
        $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true) ? $request->query('status') : null;

        $where = ['1 = 1'];
        $params = [];
        if ($role) {
            $where[] = 'role = ?';
            $params[] = $role;
        }
        if ($status) {
            $where[] = 'is_active = '.($status === 'aktif' ? 1 : 0);
        }
        if ($search !== '') {
            $where[] = '(name '.like().' ? OR identifier '.like().' ? OR faculty '.like().' ?)';
            array_push($params, "%{$search}%", "%{$search}%", "%{$search}%");
        }
        $where = implode(' AND ', $where);

        $users = Paginator::make(User::count($where, $params), 15, fn (int $limit, int $offset) => User::select(
            "SELECT users.*, (SELECT COUNT(*) FROM reports r WHERE r.reporter_id = users.id) AS reported_reports_count
             FROM users WHERE {$where} ORDER BY role, name LIMIT {$limit} OFFSET {$offset}",
            $params,
        ));

        return view('admin.users', [
            'users' => $users,
            'roles' => self::ROLES,
            'search' => $search,
            'role' => $role,
            'status' => $status,
        ]);
    }

    private function rules(Request $request, ?int $ignoreId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'identifier' => ['required', 'string', 'max:30', ['unique', 'users', 'identifier', $ignoreId]],
            'role' => ['required', ['in', array_keys(self::ROLES)]],
            'faculty' => [$request->input('role') === User::MAHASISWA ? 'required' : 'nullable', 'string', 'max:120'],
            'password' => [$ignoreId ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function store(Request $request): never
    {
        $request->merge(['identifier' => strtoupper(trim((string) $request->input('identifier')))]);
        $data = Validator::validate($this->rules($request), self::MESSAGES + ['identifier.unique' => 'NIM/NIP :input sudah terdaftar.'], self::ATTRIBUTES, 'createUser');

        $user = User::create([
            'name' => $data['name'],
            'identifier' => $data['identifier'],
            'role' => $data['role'],
            'faculty' => $data['faculty'],
            'is_active' => true,
            'password' => $data['password'],
        ]);

        redirect(route('admin.users.index'), ['status' => "Akun {$user->name} ({$user->identifier}) berhasil dibuat."]);
    }

    public function edit(Request $request, User $user): string
    {
        return view('admin.user-edit', ['target' => $user, 'roles' => self::ROLES]);
    }

    public function update(Request $request, User $user): never
    {
        $request->merge(['identifier' => strtoupper(trim((string) $request->input('identifier')))]);
        $data = Validator::validate($this->rules($request, $user->id), self::MESSAGES + ['identifier.unique' => 'NIM/NIP :input sudah dipakai pengguna lain.'], self::ATTRIBUTES);

        if ($user->id === $request->user()->id && $data['role'] !== User::ADMIN) {
            $_SESSION['_flash_new']['_old_input'] = $request->all();
            back(['error' => 'Anda tidak dapat menurunkan peran akun sendiri yang sedang aktif login.']);
        }

        $user->fill([
            'name' => $data['name'],
            'identifier' => $data['identifier'],
            'role' => $data['role'],
            'faculty' => $data['faculty'],
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        $msg = "Data akun {$user->name} diperbarui.";
        if (! empty($data['password'])) {
            $msg .= ' Kata sandi telah direset.';
        }

        redirect(route('admin.users.index'), ['status' => $msg]);
    }

    public function toggleStatus(Request $request, User $user): never
    {
        if ($user->id === $request->user()->id) {
            back(['error' => 'Anda tidak dapat menonaktifkan akun sendiri yang sedang aktif login.']);
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();
        $label = $user->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        back(['status' => "Akun {$user->name} ({$user->identifier}) berhasil {$label}."]);
    }
}
