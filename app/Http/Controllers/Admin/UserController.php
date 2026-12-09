<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const ROLES = [
        User::MAHASISWA => 'Pelapor (Mahasiswa/Sivitas)',
        User::TEKNISI => 'Teknisi Sarpras',
        User::ADMIN => 'Admin Kampus',
    ];

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $role = array_key_exists($request->query('peran'), self::ROLES) ? $request->query('peran') : null;
        $status = in_array($request->query('status'), ['aktif', 'nonaktif'], true) ? $request->query('status') : null;

        $users = User::query()
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($status === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%'.$search.'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('identifier', 'like', $like)
                    ->orWhere('faculty', 'like', $like));
            })
            ->withCount('reportedReports')
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users', [
            'users' => $users,
            'roles' => self::ROLES,
            'search' => $search,
            'role' => $role,
            'status' => $status,
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['identifier' => Str::upper(trim((string) $request->input('identifier')))]);
        $data = $request->validateWithBag('createUser', [
            'name' => ['required', 'string', 'max:120'],
            'identifier' => ['required', 'string', 'max:30', 'unique:users,identifier'],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'faculty' => [Rule::requiredIf(fn () => $request->input('role') === User::MAHASISWA), 'nullable', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'identifier.unique' => 'NIM/NIP :input sudah terdaftar.',
            'faculty.required' => 'Fakultas wajib diisi untuk peran Pelapor.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ], [
            'name' => 'nama lengkap',
            'identifier' => 'NIM / NIP',
            'role' => 'peran',
            'faculty' => 'fakultas / unit',
            'password' => 'kata sandi',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'identifier' => $data['identifier'],
            'role' => $data['role'],
            'faculty' => $data['faculty'] ?? null,
            'is_active' => true,
            'password' => $data['password'],
        ]);

        return redirect()->route('admin.users.index')->with('status', "Akun {$user->name} ({$user->identifier}) berhasil dibuat.");
    }

    public function edit(User $user)
    {
        return view('admin.user-edit', [
            'target' => $user,
            'roles' => self::ROLES,
        ]);
    }

    public function update(Request $request, User $user)
    {
        $request->merge(['identifier' => Str::upper(trim((string) $request->input('identifier')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'identifier' => ['required', 'string', 'max:30', Rule::unique('users', 'identifier')->ignore($user->id)],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
            'faculty' => [Rule::requiredIf(fn () => $request->input('role') === User::MAHASISWA), 'nullable', 'string', 'max:120'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'identifier.unique' => 'NIM/NIP :input sudah dipakai pengguna lain.',
            'faculty.required' => 'Fakultas wajib diisi untuk peran Pelapor.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($user->id === $request->user()->id && $data['role'] !== User::ADMIN) {
            return back()->with('error', 'Anda tidak dapat menurunkan peran akun sendiri yang sedang aktif login.')->withInput();
        }

        $user->fill([
            'name' => $data['name'],
            'identifier' => $data['identifier'],
            'role' => $data['role'],
            'faculty' => $data['faculty'] ?? null,
        ]);
        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }
        $user->save();

        $msg = "Data akun {$user->name} diperbarui.";
        if (! empty($data['password'])) {
            $msg .= ' Kata sandi telah direset.';
        }

        return redirect()->route('admin.users.index')->with('status', $msg);
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri yang sedang aktif login.');
        }

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        $label = $user->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('status', "Akun {$user->name} ({$user->identifier}) berhasil {$label}.");
    }
}
