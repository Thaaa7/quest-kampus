<?php component_open('layouts.mobile', ['title' => 'Pindai atau Upload QR', 'heading' => 'Pindai QR Ruangan', 'subtitle' => 'Arahkan kamera ke stiker QR atau unggah gambar QR ruangan', 'nav' => 'pindai']); ?>
    <div data-scanner data-prefix="<?= e($roomUrlPrefix) ?>" class="flex flex-1 flex-col gap-xl">
        <section id="scan-live" class="flex flex-col items-center gap-lg">
            <div class="relative w-full overflow-hidden rounded-2xl border border-outline-variant bg-camera-surface shadow-sm">
                <video class="aspect-[3/4] max-h-[420px] w-full bg-black object-cover" autoplay playsinline muted aria-label="Tampilan kamera pemindai QR"></video>
                <div class="scan-frame pointer-events-none absolute left-1/2 top-1/2 h-[220px] w-[220px] -translate-x-1/2 -translate-y-1/2" aria-hidden="true">
                    <span class="scan-line"></span>
                </div>
                <div class="pointer-events-none absolute inset-x-0 bottom-md flex justify-center px-md">
                    <span class="rounded-full border border-white/20 bg-camera-surface/85 px-md py-xs font-label text-caption text-on-camera-surface">Mencari stiker QR ruangan...</span>
                </div>
            </div>

            <div class="flex w-full flex-wrap items-center justify-center gap-sm">
                <button type="button" class="btn-secondary btn-sm" data-torch hidden aria-pressed="false">
                    <?= icon('flashlight_on', false, 'h-5 w-5') ?> Senter
                </button>
                <button type="button" class="btn-secondary btn-sm" data-camera-switch hidden>
                    <?= icon('cameraswitch', false, 'h-5 w-5') ?> Ganti Kamera
                </button>
                <button type="button" class="btn-ghost btn-sm" data-dialog-open="scan-help" aria-haspopup="dialog">
                    <?= icon('info', false, 'h-5 w-5') ?> Cara Pindai
                </button>
            </div>

            <p class="notice-info flex w-full items-start gap-sm">
                <?= icon('info', false, 'h-5 w-5 shrink-0 text-primary') ?>
                <span class="font-label text-label">Sesi pindai QR berlaku 30 menit sebagai bukti kehadiran langsung di ruangan.</span>
            </p>
            <p class="notice-info w-full" role="status" data-scan-hint hidden>QR belum terbaca? Dekatkan/jauhkan kamera 20-30 cm, nyalakan Senter, atau gunakan Upload Gambar QR di bawah.</p>
        </section>

        <section id="scan-denied" hidden class="mx-card flex flex-col items-center gap-lg px-lg py-2xl text-center">
            <?= icon('no_photography', false, 'h-12 w-12 text-on-surface-variant') ?>
            <h2 class="section-title">Kamera belum diizinkan</h2>
            <p class="text-body text-on-surface-variant" data-denied-reason>Izinkan akses kamera pada browser untuk memindai QR langsung, atau unggah gambar QR di kartu bawah.</p>
            <a href="<?= e(route('scan')) ?>" class="btn-secondary btn-sm mt-xs">Coba Aktifkan Kamera Lagi</a>
        </section>

        <?php component_open('wave-card', ['tone' => 'blue', 'padding' => 'p-lg sm:p-xl', 'aria-labelledby' => 'scan-photo-title']); ?>
            <div class="flex flex-col gap-lg">
                <div class="flex items-start gap-md">
                    <span class="tone-chip tone-blue h-10 w-10">
                        <?= icon('photo_camera', false, 'h-5 w-5') ?>
                    </span>
                    <div class="min-w-0">
                        <h2 id="scan-photo-title" class="font-title text-[17px] font-bold text-on-surface">Upload Gambar QR dari Galeri / Perangkat</h2>
                        <p class="font-label text-[13px] text-on-surface-variant mt-xs">Cocok jika Anda memakai laptop atau sudah memfoto stiker QR ruangan terlebih dahulu.</p>
                    </div>
                </div>
                
                <label class="mx-cta w-full cursor-pointer">
                    <?= icon('photo_camera', false, 'h-5 w-5') ?>
                    Upload Gambar QR (JPG / PNG / WEBP)
                    <input type="file" accept="image/*" class="sr-only" data-scan-photo>
                </label>
                <p class="font-label text-label text-on-surface" role="status" data-scan-photo-status hidden></p>
            </div>
        <?php component_close(); ?>
    </div>

    <?php slot('after'); ?>
        <dialog id="scan-unknown" class="dialog mb-0 w-full max-w-[480px] rounded-b-none sm:mb-auto sm:rounded-xl" aria-labelledby="scan-unknown-title">
            <div class="flex flex-col gap-md p-xl">
                <h2 id="scan-unknown-title" class="section-title">QR Ini Bukan Stiker Ruangan</h2>
                <p class="text-body text-on-surface-variant">QR yang dipindai tidak terdaftar di sistem Lapor Fasilitas Kampus. Pastikan Anda memindai stiker QR resmi di pintu ruangan.</p>
                <button type="button" class="btn-primary w-full" data-scan-retry>Pindai Ulang</button>
            </div>
        </dialog>

        <dialog id="scan-help" class="dialog mb-0 w-full max-w-[480px] rounded-b-none sm:mb-auto sm:rounded-xl" aria-labelledby="scan-help-title">
            <div class="flex flex-col gap-md p-xl">
                <div class="flex items-start justify-between gap-md">
                    <h2 id="scan-help-title" class="section-title">Cara Pindai QR Ruangan</h2>
                    <button type="button" class="btn-icon -mr-sm -mt-sm" data-dialog-close aria-label="Tutup"><?= icon('close') ?></button>
                </div>
                <ol class="flex list-decimal flex-col gap-sm pl-lg font-body text-body text-on-surface-variant">
                    <li>Arahkan kamera ke stiker QR ruangan dengan jarak 20 sampai 30 cm hingga fokus.</li>
                    <li>Setelah halaman profil ruangan terbuka, Anda dapat membuat laporan baru atau mengonfirmasi laporan yang sudah ada (berlaku 30 menit).</li>
                    <li>Jika kamera tidak tersedia atau gambar buram, gunakan tombol <strong>Upload Gambar QR</strong> dari penyimpanan perangkat.</li>
                </ol>
                <button type="button" class="btn-primary w-full" data-dialog-close>Mengerti</button>
            </div>
        </dialog>
    <?php endslot(); ?>
<?php component_close(); ?>
