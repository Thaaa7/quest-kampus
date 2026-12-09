@php
    use App\Models\User;
@endphp
<x-layouts.admin :title="'Ubah Akun '.$target->identifier" active="users">
    <a href="{{ route('admin.users.index') }}" class="link inline-flex min-h-[44px] items-center gap-sm self-start no-underline hover:underline">
        <x-icon name="arrow_back" class="h-5 w-5" /> Kembali ke Manajemen Akun
    </a>

    <div class="flex flex-wrap items-center justify-between gap-md">
        <div>
            <h1 class="font-headline text-headline">Ubah Akun Pengguna</h1>
            <p class="meta">{{ $target->name }} · <span class="font-code">{{ $target->identifier }}</span></p>
        </div>
        <x-stamp :status="$target->is_active ? 'aktif' : 'nonaktif'" size="lg" />
    </div>

    <form method="POST" action="{{ route('admin.users.update', $target) }}" class="card flex max-w-[600px] flex-col gap-lg p-lg sm:p-xl" data-submitting="Menyimpan perubahan…">
        @csrf
        @method('PUT')
        <div class="flex flex-col gap-xs">
            <label for="name" class="field-label">Nama lengkap</label>
            <input id="name" name="name" value="{{ old('name', $target->name) }}" required maxlength="120" @class(['input', 'input-error' => $errors->has('name')])>
            @error('name')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="grid gap-md sm:grid-cols-2">
            <div class="flex flex-col gap-xs">
                <label for="identifier" class="field-label">NIM / NIP</label>
                <input id="identifier" name="identifier" value="{{ old('identifier', $target->identifier) }}" required maxlength="30" @class(['input font-code uppercase', 'input-error' => $errors->has('identifier')])>
                @error('identifier')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex flex-col gap-xs">
                <label for="role" class="field-label">Peran</label>
                <select id="role" name="role" required @class(['input', 'input-error' => $errors->has('role')])>
                    @foreach ($roles as $rKey => $rLabel)
                        <option value="{{ $rKey }}" @selected(old('role', $target->role) === $rKey)>{{ $rLabel }}</option>
                    @endforeach
                </select>
                @error('role')<p class="field-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="flex flex-col gap-xs">
            <label for="faculty" class="field-label">Fakultas / Unit</label>
            <input id="faculty" name="faculty" value="{{ old('faculty', $target->faculty) }}" maxlength="120" @class(['input', 'input-error' => $errors->has('faculty')])>
            @error('faculty')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <div class="panel flex flex-col gap-md p-lg">
            <div>
                <h2 class="field-label font-semibold">Reset Kata Sandi (Opsional)</h2>
                <p class="meta">Kosongkan kedua kolom di bawah jika tidak ingin mengubah kata sandi pengguna.</p>
            </div>
            <div class="grid gap-md sm:grid-cols-2">
                <div class="flex flex-col gap-xs">
                    <label for="password" class="field-label">Kata sandi baru</label>
                    <input id="password" type="password" name="password" minlength="8" @class(['input', 'input-error' => $errors->has('password')])>
                    @error('password')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="password_confirmation" class="field-label">Konfirmasi kata sandi baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" class="input">
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-sm pt-sm">
            <a href="{{ route('admin.users.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Perubahan</button>
        </div>
    </form>
</x-layouts.admin>
