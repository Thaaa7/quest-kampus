@php
    use App\Models\User;
@endphp
<x-layouts.admin title="Manajemen Akun Pengguna" active="users" flush-top>
    <x-slot:hero>
        <section class="mx-header py-lg" aria-label="Header Manajemen Akun">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto max-w-[1280px] px-lg lg:px-xl">
                <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Manajemen Akun Pengguna</h1>
                <p class="mt-[2px] font-caption text-[13px] text-white/80">Buat akun baru, kelola peran, reset kata sandi, dan aktif/nonaktifkan akun tanpa akses terminal.</p>
            </div>
        </section>
    </x-slot:hero>

    <div class="grid items-start gap-xl xl:grid-cols-[1fr_360px]">
        {{-- Kolom Kiri: Filter & Tabel Akun --}}
        <div class="flex min-w-0 flex-col gap-md">
            <form method="GET" action="{{ route('admin.users.index') }}" class="mx-card grid gap-md p-md sm:grid-cols-2 lg:grid-cols-[1fr_170px_140px_auto]">
                <div class="relative sm:col-span-2 lg:col-span-1">
                    <label for="user-q" class="sr-only">Cari akun</label>
                    <x-icon name="search" class="pointer-events-none absolute left-md top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
                    <input id="user-q" type="search" name="q" value="{{ $search }}" placeholder="Cari nama, NIM/NIP, atau fakultas..." class="input py-[8px] pl-[38px] text-[13px]">
                </div>
                <select name="peran" aria-label="Filter peran" class="input py-[8px] text-[13px]">
                    <option value="">Semua Peran</option>
                    @foreach ($roles as $rKey => $rLabel)
                        <option value="{{ $rKey }}" @selected($role === $rKey)>{{ $rLabel }}</option>
                    @endforeach
                </select>
                <select name="status" aria-label="Filter status akun" class="input py-[8px] text-[13px]">
                    <option value="">Semua Status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
                <div class="flex gap-sm sm:col-span-2 lg:col-span-1">
                    <button type="submit" class="btn-secondary btn-sm flex-1 lg:flex-none">Filter</button>
                    @if ($search !== '' || $role || $status)
                        <a href="{{ route('admin.users.index') }}" class="btn-ghost btn-sm">Reset</a>
                    @endif
                </div>
            </form>

            <section class="mx-card overflow-x-auto" aria-label="Daftar akun pengguna">
                <table class="table-stack w-full border-collapse">
                    <thead>
                        <tr class="border-b border-outline-variant">
                            <th class="th" scope="col">Pengguna</th>
                            <th class="th" scope="col">NIM / NIP</th>
                            <th class="th" scope="col">Peran</th>
                            <th class="th" scope="col">Laporan</th>
                            <th class="th" scope="col">Status</th>
                            <th class="th text-right" scope="col">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse ($users as $u)
                            @php
                                $rolePill = match ($u->role) {
                                    User::ADMIN => 'bg-success-container text-success border-success/25',
                                    User::TEKNISI => 'bg-secondary-container text-secondary border-secondary/25',
                                    default => 'bg-primary-container text-on-primary-container border-primary/25',
                                };
                            @endphp
                            <tr class="hover:bg-surface-hover">
                                <td class="td td-main">
                                    <div class="flex items-center gap-sm">
                                        <x-avatar :user="$u" size="sm" />
                                        <div>
                                            <span class="block font-label font-semibold text-on-surface">{{ $u->name }}</span>
                                            <span class="meta">{{ $u->faculty ?: '-' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="td whitespace-nowrap font-code text-code-sm" data-label="NIM / NIP">{{ $u->identifier }}</td>
                                <td class="td" data-label="Peran">
                                    <span class="inline-flex whitespace-nowrap rounded-full border px-sm py-[2px] font-label text-[12px] font-medium {{ $rolePill }}">
                                        {{ $u->roleLabel() }}
                                    </span>
                                </td>
                                <td class="td font-code text-code-sm" data-label="Laporan">{{ $u->reported_reports_count }}</td>
                                <td class="td" data-label="Status">
                                    <x-stamp :status="$u->is_active ? 'aktif' : 'nonaktif'" />
                                </td>
                                <td class="td text-right" data-label="Aksi">
                                    <div class="inline-flex flex-wrap items-center justify-end gap-xs">
                                        <a href="{{ route('admin.users.edit', $u) }}" class="btn-secondary btn-sm">Ubah</a>
                                        @if ($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="{{ $u->is_active ? 'btn-danger-outline' : 'btn-secondary' }} btn-sm">
                                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="td py-2xl text-center meta">Tidak ada akun pengguna yang cocok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
            {{ $users->links() }}
        </div>

        {{-- Kolom Kanan: Form Buat Akun Baru --}}
        <aside class="mx-card sticky top-[84px] flex flex-col gap-md p-lg sm:p-xl">
            <div>
                <h2 class="section-title">Buat Akun Baru</h2>
                <p class="meta">Tambahkan akun Pelapor, Teknisi, atau Admin baru.</p>
            </div>
            <form method="POST" action="{{ route('admin.users.store') }}" class="flex flex-col gap-md" data-submitting="Menyimpan akun…">
                @csrf
                <div class="flex flex-col gap-xs">
                    <label for="create_name" class="field-label">Nama lengkap</label>
                    <input id="create_name" name="name" value="{{ $errors->createUser->any() ? old('name') : '' }}" required maxlength="120" placeholder="Contoh: Ni Putu Sinta Dewi" @class(['input', 'input-error' => $errors->createUser->has('name')])>
                    @if ($errors->createUser->has('name'))<p class="field-error">{{ $errors->createUser->first('name') }}</p>@endif
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="create_identifier" class="field-label">NIM / NIP</label>
                    <input id="create_identifier" name="identifier" value="{{ $errors->createUser->any() ? old('identifier') : '' }}" required maxlength="30" placeholder="Contoh: 2215101014 atau TKN002" @class(['input font-code uppercase', 'input-error' => $errors->createUser->has('identifier')])>
                    @if ($errors->createUser->has('identifier'))<p class="field-error">{{ $errors->createUser->first('identifier') }}</p>@endif
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="create_role" class="field-label">Peran akun</label>
                    <select id="create_role" name="role" required @class(['input', 'input-error' => $errors->createUser->has('role')])>
                        @foreach ($roles as $rKey => $rLabel)
                            <option value="{{ $rKey }}" @selected(($errors->createUser->any() ? old('role') : User::MAHASISWA) === $rKey)>{{ $rLabel }}</option>
                        @endforeach
                    </select>
                    @if ($errors->createUser->has('role'))<p class="field-error">{{ $errors->createUser->first('role') }}</p>@endif
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="create_faculty" class="field-label">Fakultas / Unit <span class="meta">(wajib bagi Pelapor)</span></label>
                    <input id="create_faculty" name="faculty" value="{{ $errors->createUser->any() ? old('faculty') : '' }}" maxlength="120" placeholder="Contoh: Fakultas Teknik dan Kejuruan" @class(['input', 'input-error' => $errors->createUser->has('faculty')])>
                    @if ($errors->createUser->has('faculty'))<p class="field-error">{{ $errors->createUser->first('faculty') }}</p>@endif
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="create_password" class="field-label">Kata sandi <span class="meta">(min. 8 karakter)</span></label>
                    <input id="create_password" type="password" name="password" required minlength="8" @class(['input', 'input-error' => $errors->createUser->has('password')])>
                    @if ($errors->createUser->has('password'))<p class="field-error">{{ $errors->createUser->first('password') }}</p>@endif
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="create_password_confirmation" class="field-label">Konfirmasi kata sandi</label>
                    <input id="create_password_confirmation" type="password" name="password_confirmation" required minlength="8" class="input">
                </div>
                <button type="submit" class="mx-cta mt-sm w-full">Simpan Akun Baru</button>
            </form>
        </aside>
    </div>
</x-layouts.admin>
