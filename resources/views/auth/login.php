<?php
    // Akun demo hanya ditampilkan saat debug aktif (config.php), matikan di produksi.
    $demo = config('debug') ? [
        ['Pelapor (Madya · 5 valid)', '2210001'],
        ['Pelapor (Utama · 15 valid)', '2210002'],
        ['Teknisi Sarpras', 'TKN001'],
        ['Admin Kampus', 'ADM001'],
    ] : [];
?>
<?php component_open('layouts.mobile', ['title' => 'Masuk', 'wide' => true]); ?>
    <div class="grid items-start gap-2xl py-md lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)] lg:items-center lg:gap-3xl lg:py-xl">
        <section class="order-2 lg:order-1 flex flex-col gap-lg" aria-labelledby="judul-masuk">
            <div class="mx-header rounded-2xl p-lg sm:p-xl">
                <svg class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                    <circle cx="115" cy="75" r="85" />
                </svg>
                <div class="relative z-10 flex flex-col gap-md">
                    <div class="inline-flex items-center gap-sm self-start rounded-full bg-white/15 px-md py-xs font-label text-[12px] font-semibold text-white backdrop-blur-sm">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-white font-code text-[10px] font-bold text-[#1D4ED8]" aria-hidden="true">LF</span>
                        <span>Layanan Pelaporan Fasilitas Kampus</span>
                    </div>
                    <h1 id="judul-masuk" class="font-display text-[26px] font-semibold leading-[34px] tracking-[-0.03em] text-white sm:text-[32px] sm:leading-[38px] md:text-display">Laporkan kerusakan fasilitas dari pintu ruangan.</h1>
                    <p class="max-w-[46ch] text-body text-white/85">Pindai atau unggah QR ruangan, pantau pengerjaan teknisi lengkap dengan foto Before/After, dan raih e-sertifikat resmi kontribusi kampus.</p>
                </div>
            </div>

            <div class="mx-card p-lg sm:p-xl">
                <h2 class="font-title text-[17px] font-semibold text-on-surface mb-md">Alur Pelaporan Transparan</h2>
                <ol class="flex flex-col gap-md">
                    <li class="grid grid-cols-[32px_1fr] items-start gap-md">
                        <span class="tone-chip tone-blue h-8 w-8 font-code text-[12px] font-bold">01</span>
                        <div class="flex flex-col gap-[2px]">
                            <span class="font-label text-label font-semibold text-on-surface">Pindai atau Upload QR Ruangan</span>
                            <span class="font-caption text-caption text-on-surface-variant">Pastikan laporan dikirim langsung dari ruangan terkait dengan sesi QR 30 menit.</span>
                        </div>
                    </li>
                    <li class="grid grid-cols-[32px_1fr] items-start gap-md">
                        <span class="tone-chip tone-blue h-8 w-8 font-code text-[12px] font-bold">02</span>
                        <div class="flex flex-col gap-[2px]">
                            <span class="font-label text-label font-semibold text-on-surface">Konfirmasi Masalah &amp; Prioritas Mendesak</span>
                            <span class="font-caption text-caption text-on-surface-variant">10 konfirmasi dalam 60 menit menaikkan tiket otomatis ke prioritas Mendesak.</span>
                        </div>
                    </li>
                    <li class="grid grid-cols-[32px_1fr] items-start gap-md">
                        <span class="tone-chip tone-blue h-8 w-8 font-code text-[12px] font-bold">03</span>
                        <div class="flex flex-col gap-[2px]">
                            <span class="font-label text-label font-semibold text-on-surface">Bukti Foto After &amp; E-Sertifikat SKP</span>
                            <span class="font-caption text-caption text-on-surface-variant">Capai 5 atau 15 laporan valid selesai untuk mengklaim e-sertifikat terverifikasi BEM.</span>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <div class="order-1 lg:order-2 flex flex-col gap-lg">
            <form method="POST" action="<?= e(route('login.attempt')) ?>" class="mx-card flex flex-col gap-lg p-lg sm:p-xl" data-submitting="Memeriksa…">
                <?= csrf_field() ?>
                <div class="flex flex-col gap-xs">
                    <h2 class="font-headline text-headline">Masuk Akun</h2>
                    <p class="meta">Gunakan NIM atau NIP yang terdaftar di sistem kampus.</p>
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="identifier" class="field-label">NIM atau NIP</label>
                    <input id="identifier" name="identifier" type="text" inputmode="text" autocomplete="username" value="<?= e(old('identifier')) ?>" required autofocus
                           class="<?= cls(['input font-code', 'input-error' => $errors->has('identifier')]) ?>">
                    <?php if ($errors->has('identifier')): $message = $errors->first('identifier'); ?><p class="field-error" role="alert"><?= e($message) ?></p><?php endif; ?>
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="password" class="field-label">Kata sandi</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                               class="<?= cls(['input pr-[52px]', 'input-error' => $errors->has('password')]) ?>" <?php if ($errors->has('password')): $message = $errors->first('password'); ?> aria-describedby="password-error" <?php endif; ?>>
                        <button type="button" class="btn-icon absolute right-[2px] top-1/2 -translate-y-1/2" data-toggle-password="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                            <span data-icon-show><?= icon('visibility', false, 'h-5 w-5') ?></span>
                            <span data-icon-hide hidden><?= icon('visibility_off', false, 'h-5 w-5') ?></span>
                        </button>
                    </div>
                    <?php if ($errors->has('password')): $message = $errors->first('password'); ?><p id="password-error" class="field-error" role="alert"><?= e($message) ?></p><?php endif; ?>
                </div>
                <label class="flex min-h-[44px] items-center gap-sm font-label text-label">
                    <input type="checkbox" name="remember" value="1" class="h-5 w-5 rounded-sm border-outline text-primary focus:ring-primary">
                    Tetap masuk di perangkat ini
                </label>
                <button type="submit" class="mx-cta mt-xs w-full">Masuk ke Layanan</button>
                <p class="meta">Lupa kata sandi atau akun nonaktif? Hubungi Admin Sarpras kampus.</p>
            </form>

            <?php if ($demo): ?>
                <section class="mx-card overflow-hidden" aria-labelledby="akun-demo">
                    <h2 id="akun-demo" class="border-b border-outline-variant bg-surface-inset px-lg py-md font-label text-label font-semibold">Akun demo (lokal), kata sandi <span class="font-code">laporfasilitas</span></h2>
                    <ul class="flex flex-col divide-y divide-outline-variant">
                        <?php foreach ($demo as [$label, $id]): ?>
                            <li class="flex min-h-[48px] items-center justify-between gap-md px-lg py-sm">
                                <span class="font-label text-label"><?= e($label) ?> <span class="font-code text-on-surface-variant"><?= e($id) ?></span></span>
                                <button type="button" class="btn-secondary btn-sm shrink-0" data-fill-login="<?= e($id) ?>" aria-label="Isi form dengan akun <?= e($id) ?>">Isi</button>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <a href="<?= e(route('verify')) ?>" class="mx-strip flex items-center justify-between gap-md rounded-2xl px-lg py-md shadow-md transition-opacity hover:opacity-95">
                <span class="flex items-center gap-sm font-label text-label font-semibold">
                    <?= icon('verified', false, 'h-5 w-5 shrink-0') ?>
                    <span>Verifikator BEM: cek keaslian e-sertifikat tanpa login</span>
                </span>
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        </div>
    </div>
<?php component_close(); ?>
