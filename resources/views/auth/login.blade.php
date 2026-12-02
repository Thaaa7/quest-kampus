@php
    // Akun demo hanya ditampilkan di lingkungan lokal, tidak pernah di situs live.
    $demo = app()->environment('local') ? [['Mahasiswa', '2210001'], ['Mahasiswa 1.560 XP', '2210002'], ['Teknisi', 'TKN001'], ['Admin', 'ADM001']] : [];
@endphp
<x-layouts.mobile title="Masuk" wide>
    {{-- Belah dua di layar lebar: ilustrasi di kiri, kartu dialog RPG di kanan. --}}
    <div class="grid items-center gap-xl lg:grid-cols-2">
    <section class="card overflow-hidden" aria-labelledby="judul-masuk">
        <img src="{{ asset('images/kampus-malam.svg') }}" alt="" width="640" height="360" data-pixel class="aspect-[16/9] w-full object-cover">
        <div class="flex flex-col gap-sm p-xl">
            <p id="judul-masuk" class="font-display text-[34px] leading-[40px] text-gold md:text-display">Kampus Quest</p>
            <p class="text-body text-on-surface-variant">Lapor kerusakan fasilitas dari QR di pintu ruangan. XP-mu cair saat teknisi selesai memperbaikinya.</p>
        </div>
    </section>

    <div class="flex flex-col gap-lg">
    <form method="POST" action="{{ route('login.attempt') }}" class="card flex flex-col gap-lg p-xl" data-submitting="Memeriksa…">
        @csrf
        <h1 class="font-headline text-headline">Masuk</h1>
        <div class="flex flex-col gap-xs">
            <label for="identifier" class="field-label">NIM atau NIP</label>
            <input id="identifier" name="identifier" type="text" inputmode="text" autocomplete="username" value="{{ old('identifier') }}" required autofocus
                   @class(['input font-code', 'input-error' => $errors->has('identifier')])>
            @error('identifier')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="flex flex-col gap-xs">
            <label for="password" class="field-label">Kata sandi</label>
            <div class="relative">
                <input id="password" name="password" type="password" autocomplete="current-password" required
                       @class(['input pr-[52px]', 'input-error' => $errors->has('password')]) @error('password') aria-describedby="password-error" @enderror>
                <button type="button" class="btn-icon absolute right-[2px] top-1/2 -translate-y-1/2" data-toggle-password="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                    <span data-icon-show><x-icon name="visibility" class="h-5 w-5" /></span>
                    <span data-icon-hide hidden><x-icon name="visibility_off" class="h-5 w-5" /></span>
                </button>
            </div>
            @error('password')<p id="password-error" class="field-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <label class="flex min-h-[44px] items-center gap-sm font-label text-label">
            <input type="checkbox" name="remember" value="1" class="h-5 w-5 rounded-sm border-outline text-primary focus:ring-primary">
            Tetap masuk di perangkat ini
        </label>
        <button type="submit" class="btn-primary w-full">Masuk</button>
        <p class="meta">Lupa kata sandi? Hubungi admin Sarpras kampus.</p>
    </form>

    @if ($demo)
        <section class="panel flex flex-col gap-sm p-lg" aria-labelledby="akun-demo">
            <h2 id="akun-demo" class="font-label text-label font-semibold">Akun demo (lokal), kata sandi <span class="font-code">kampusquest</span></h2>
            <ul class="flex flex-col divide-y divide-outline-variant">
                @foreach ($demo as [$label, $id])
                    <li class="flex min-h-[48px] items-center justify-between gap-sm">
                        <span class="font-label text-label">{{ $label }} <span class="font-code text-on-surface-variant">{{ $id }}</span></span>
                        <button type="button" class="btn-secondary btn-sm" data-fill-login="{{ $id }}" aria-label="Isi form dengan akun {{ $id }}">Isi</button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <a href="{{ route('verify') }}" class="link self-start">Pengurus BEM: cek keaslian sertifikat tanpa login</a>
    </div>
    </div>
</x-layouts.mobile>
