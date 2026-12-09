@php
    // Akun demo hanya ditampilkan di lingkungan lokal, tidak pernah di produksi.
    $demo = app()->environment('local') ? [
        ['Pelapor (Madya · 5 valid)', '2210001'],
        ['Pelapor (Utama · 15 valid)', '2210002'],
        ['Teknisi Sarpras', 'TKN001'],
        ['Admin Kampus', 'ADM001'],
    ] : [];
@endphp
<x-layouts.mobile title="Masuk" wide>
    <div class="grid items-start gap-2xl py-md lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:gap-3xl lg:py-xl">
        <section class="order-2 lg:order-1 flex flex-col gap-xl" aria-labelledby="judul-masuk">
            <div class="flex flex-col gap-md">
                <span class="floating-pill self-start font-code text-[12px] text-primary">Layanan Pelaporan Fasilitas Kampus</span>
                <h1 id="judul-masuk" class="font-display text-[28px] font-semibold leading-[36px] tracking-[-0.03em] text-on-surface sm:text-[32px] sm:leading-[38px] md:text-display">Laporkan kerusakan fasilitas dari pintu ruangan.</h1>
                <p class="max-w-[46ch] text-body text-on-surface-variant">Pindai atau unggah QR ruangan, pantau pengerjaan teknisi lengkap dengan foto Before/After, dan raih e-sertifikat resmi kontribusi kampus.</p>
            </div>

            <x-wave-card tone="blue" padding="p-lg sm:p-xl">
                <h2 class="font-title text-[17px] font-semibold text-on-surface mb-md">Alur Pelaporan Transparan</h2>
                <ol class="flex flex-col gap-md">
                    <li class="grid grid-cols-[32px_1fr] items-start gap-md">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-surface/95 font-code text-[12px] font-bold text-primary shadow-sm">01</span>
                        <div class="flex flex-col gap-[2px]">
                            <span class="font-label text-label font-semibold text-on-surface">Pindai atau Upload QR Ruangan</span>
                            <span class="font-caption text-caption text-on-surface/80">Pastikan laporan dikirim langsung dari ruangan terkait dengan sesi QR 30 menit.</span>
                        </div>
                    </li>
                    <li class="grid grid-cols-[32px_1fr] items-start gap-md">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-surface/95 font-code text-[12px] font-bold text-primary shadow-sm">02</span>
                        <div class="flex flex-col gap-[2px]">
                            <span class="font-label text-label font-semibold text-on-surface">Konfirmasi Masalah & Prioritas Mendesak</span>
                            <span class="font-caption text-caption text-on-surface/80">10 konfirmasi dalam 60 menit menaikkan tiket otomatis ke prioritas Mendesak.</span>
                        </div>
                    </li>
                    <li class="grid grid-cols-[32px_1fr] items-start gap-md">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-surface/95 font-code text-[12px] font-bold text-primary shadow-sm">03</span>
                        <div class="flex flex-col gap-[2px]">
                            <span class="font-label text-label font-semibold text-on-surface">Bukti Foto After & E-Sertifikat SKP</span>
                            <span class="font-caption text-caption text-on-surface/80">Capai 5 atau 15 laporan valid selesai untuk mengklaim e-sertifikat terverifikasi BEM.</span>
                        </div>
                    </li>
                </ol>
            </x-wave-card>
        </section>

        <div class="order-1 lg:order-2 flex flex-col gap-lg">
            <form method="POST" action="{{ route('login.attempt') }}" class="card flex flex-col gap-lg p-lg sm:p-xl" data-submitting="Memeriksa…">
                @csrf
                <div class="flex flex-col gap-xs">
                    <h2 class="font-headline text-headline">Masuk Akun</h2>
                    <p class="meta">Gunakan NIM atau NIP yang terdaftar di sistem kampus.</p>
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="identifier" class="field-label">NIM atau NIP</label>
                    <input id="identifier" name="identifier" type="text" inputmode="text" autocomplete="username" value="{{ old('identifier') }}" required autofocus
                           @class(['input font-code', 'input-error' => $errors->has('identifier')])>
                    @error('identifier')<p class="field-error" role="alert">{{ $message }}</p>@enderror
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
                <button type="submit" class="btn-primary mt-xs w-full">Masuk ke Layanan</button>
                <p class="meta">Lupa kata sandi atau akun nonaktif? Hubungi Admin Sarpras kampus.</p>
            </form>

            @if ($demo)
                <section class="panel flex flex-col gap-sm p-lg" aria-labelledby="akun-demo">
                    <h2 id="akun-demo" class="font-label text-label font-semibold">Akun demo (lokal), kata sandi <span class="font-code">laporfasilitas</span></h2>
                    <ul class="flex flex-col divide-y divide-outline-variant">
                        @foreach ($demo as [$label, $id])
                            <li class="flex min-h-[48px] items-center justify-between gap-md py-sm">
                                <span class="font-label text-label">{{ $label }} <span class="font-code text-on-surface-variant">{{ $id }}</span></span>
                                <button type="button" class="btn-secondary btn-sm shrink-0" data-fill-login="{{ $id }}" aria-label="Isi form dengan akun {{ $id }}">Isi</button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <a href="{{ route('verify') }}" class="link self-start">Verifikator BEM: cek keaslian e-sertifikat tanpa login</a>
        </div>
    </div>
</x-layouts.mobile>
