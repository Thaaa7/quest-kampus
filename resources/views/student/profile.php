<?php
    use App\Support\Format;
?>
<?php component_open('layouts.mobile', ['title' => 'Profil & E-Sertifikat', 'nav' => 'profil', 'wide' => true, 'flush-top' => true]); ?>
    <?php slot('hero'); ?>
        <div class="mx-header h-[108px] sm:h-[120px]" aria-hidden="true">
            <svg class="pointer-events-none absolute -right-8 -top-8 h-48 w-48 text-white/10" viewBox="0 0 200 200" fill="currentColor">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <svg class="pointer-events-none absolute left-1/2 top-0 h-32 w-64 -translate-x-1/2 text-white/10" viewBox="0 0 300 120" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M20 120C60 30 240 30 280 120" />
                <path d="M50 120C85 50 215 50 250 120" />
            </svg>
        </div>
    <?php endslot(); ?>

    
    <section class="mx-card relative z-10 -mt-[78px] overflow-hidden sm:-mt-[86px]" aria-label="Identitas Pelapor">
        <div class="flex items-start gap-md p-lg">
            <div class="flex shrink-0 flex-col items-center">
                <?= component('avatar', ['user' => $user, 'size' => 'lg', 'class' => 'ring-2 ring-surface']) ?>
                <span class="relative z-10 -mt-2.5 rounded-full bg-primary px-sm py-[2px] font-label text-[10px] font-bold uppercase tracking-wider text-on-primary shadow-sm ring-2 ring-surface">
                    Pelapor
                </span>
            </div>

            <div class="min-w-0 flex-1">
                <h1 class="font-headline text-[19px] font-bold leading-tight text-on-surface sm:text-[22px]"><?= e($user->name) ?></h1>
                <p class="mt-[2px] font-code text-[12px] text-on-surface-variant"><?= e($user->identifier) ?> · <?= e($user->faculty ?: 'Sivitas Akademika') ?></p>
                <a href="<?= e(route('my-reports', ['tab' => 'selesai'])) ?>" class="mt-sm inline-flex items-center gap-xs rounded-full bg-surface-inset px-md py-[4px] font-label text-[13px] font-semibold text-on-surface transition-colors hover:bg-surface-muted">
                    <?= icon('check_circle', false, 'h-4 w-4 shrink-0 text-primary') ?>
                    <span><?= e($validReports) ?> Laporan Valid</span>
                    <svg class="h-3.5 w-3.5 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </div>

            <a href="<?= e(route('scan')) ?>" class="hidden shrink-0 flex-col items-center justify-center rounded-xl border border-outline-variant bg-surface-inset px-sm py-xs text-center transition-colors hover:border-primary min-[360px]:flex">
                <?= icon('qr_code_2', false, 'h-8 w-8 text-on-surface') ?>
                <span class="mt-[2px] font-label text-[10px] font-semibold text-primary">Pindai QR</span>
            </a>
        </div>

        <a href="<?= e(route('my-reports')) ?>" class="flex items-center justify-between gap-md border-t border-outline-variant px-lg py-md transition-colors hover:bg-surface-inset">
            <span class="flex items-center gap-sm font-label text-[14px] font-medium text-on-surface">
                <?= icon('assignment', false, 'h-5 w-5 shrink-0 text-on-surface-variant') ?>
                <span>Lihat Laporan Saya</span>
            </span>
            <span class="flex items-center gap-xs font-label text-[13px] font-semibold text-primary">
                <span><?= e($activeReports) ?> aktif</span>
                <svg class="h-4 w-4 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </span>
        </a>
    </section>

    
    <section class="mx-card flex flex-col gap-md p-lg" aria-label="Ringkasan progres sertifikat">
        <div class="flex items-center justify-between gap-sm">
            <div class="flex min-w-0 flex-wrap items-center gap-sm">
                <?= icon('workspace_premium', false, 'h-5 w-5 shrink-0 text-on-surface-variant') ?>
                <span class="font-label text-[15px] font-semibold text-on-surface">Progres E-Sertifikat</span>
                <span class="pill-muted font-code text-[11px]"><?= e(min($validReports, 15)) ?>/15 laporan valid</span>
            </div>
            <a href="#klaim-sertifikat-judul" aria-label="Lihat bagian klaim e-sertifikat" class="shrink-0 text-on-surface-variant hover:text-primary">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        </div>

        <div class="mx-callout">
            <?php if ($validReports < 5): ?>
                Kirim dan selesaikan <strong class="font-bold text-primary"><?= e(5 - $validReports) ?> laporan valid lagi</strong> untuk membuka klaim <strong>E-Sertifikat Kontribusi Madya (5 SKP)</strong>.
            <?php elseif ($validReports < 15): ?>
                Syarat Madya terpenuhi. Selesaikan <strong class="font-bold text-primary"><?= e(15 - $validReports) ?> laporan valid lagi</strong> untuk membuka klaim <strong>E-Sertifikat Kontribusi Utama (10 SKP)</strong>.
            <?php else: ?>
                Selamat, seluruh syarat klaim <strong class="font-bold text-primary">E-Sertifikat Madya &amp; Utama</strong> telah terpenuhi.
            <?php endif; ?>
        </div>
    </section>

    
    <a href="<?= e(route('verify')) ?>" class="mx-strip flex items-center justify-between gap-md rounded-2xl px-lg py-md shadow-md transition-opacity hover:opacity-95">
        <span class="flex min-w-0 items-center gap-sm font-headline text-[15px] font-bold">
            <?= icon('verified', false, 'h-5 w-5 shrink-0') ?>
            <span class="truncate">Verifikasi E-Sertifikat Resmi BEM</span>
        </span>
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
    </a>

    
    <section class="flex flex-col gap-md" aria-labelledby="klaim-sertifikat-judul">
        <div>
            <h2 id="klaim-sertifikat-judul" class="section-title">Klaim E-Sertifikat Kontribusi</h2>
            <p class="meta">Sertifikat dihitung berdasarkan jumlah laporan kerusakan milik Anda yang berhasil diselesaikan teknisi.</p>
        </div>

        <div class="grid gap-md md:grid-cols-2">
            <?php foreach ($certificateTypes as $key => $info): ?>
                <?php
                    $cert = $certificates[$key] ?? null;
                    $required = $info['min_valid_reports'];
                    $progress = min(100, (int) round(($validReports / max(1, $required)) * 100));
                    $eligible = $validReports >= $required;
                    $remaining = max(0, $required - $validReports);
                ?>
                <article class="mx-card flex flex-col justify-between gap-lg p-lg sm:p-xl">
                    <div class="flex items-start justify-between gap-sm">
                        <div class="min-w-0">
                            <span class="font-code text-[12px] font-bold text-on-surface-variant">REKOMENDASI <?= e($info['skp']) ?> SKP</span>
                            <h3 class="mt-xs font-headline text-[20px] font-bold text-on-surface"><?= e($info['name']) ?></h3>
                            <p class="mt-xs font-label text-[13px] text-on-surface-variant">Syarat minimal <?= e($required) ?> laporan valid selesai</p>
                        </div>
                        <?php if ($cert): ?>
                            <?= component('stamp', ['status' => 'valid']) ?>
                        <?php else: ?>
                            <span class="pill-muted font-code"><?= e(min($validReports, $required)) ?> / <?= e($required) ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($cert): ?>
                        <div class="flex flex-col gap-xs rounded-xl border border-outline-variant bg-surface-inset p-lg">
                            <span class="meta">Nomor Seri Terbit</span>
                            <span class="font-code text-[14px] font-bold text-on-surface"><?= e($cert->serial) ?></span>
                            <span class="meta">Diterbitkan <?= e(Format::longDate($cert->issued_at)) ?> · <?= e($cert->valid_reports) ?> laporan valid</span>
                        </div>
                        <div class="mt-xs flex flex-col gap-sm sm:flex-row">
                            <a href="<?= e(route('certificate.pdf', $cert)) ?>" class="mx-cta flex-1">
                                <?= icon('download', false, 'h-5 w-5') ?> Unduh PDF Sertifikat
                            </a>
                            <a href="<?= e(route('verify.show', $cert->serial)) ?>" class="btn-secondary">Verifikasi</a>
                        </div>
                    <?php else: ?>
                        <div class="flex flex-col gap-sm">
                            <div class="flex justify-between font-code text-[12px] text-on-surface-variant">
                                <span>Progres: <?= e(min($validReports, $required)) ?>/<?= e($required) ?> laporan</span>
                                <span><?= e($progress) ?>%</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e($progress) ?>" aria-label="Progres <?= e($info['name']) ?>">
                                <div class="h-full rounded-full bg-primary transition-all" style="width: <?= e($progress) ?>%"></div>
                            </div>
                        </div>
                        <?php if ($eligible): ?>
                            <form method="POST" action="<?= e(route('certificate.claim', $key)) ?>" class="mt-xs" data-submitting="Menerbitkan sertifikat…">
                                <?= csrf_field() ?>
                                <button type="submit" class="mx-cta w-full">
                                    <?= icon('workspace_premium', false, 'h-5 w-5') ?> Klaim E-Sertifikat Sekarang
                                </button>
                            </form>
                        <?php else: ?>
                            <button type="button" disabled class="btn-secondary mt-xs w-full opacity-75">
                                Butuh <?= e($remaining) ?> laporan valid selesai lagi
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    
    <section class="mx-card overflow-hidden" aria-label="Pintasan aktivitas dan akun">
        <ul class="divide-y divide-outline-variant">
            <li>
                <a href="<?= e(route('my-reports', ['tab' => 'aktif'])) ?>" class="flex min-h-[52px] items-center justify-between gap-md px-lg py-sm transition-colors hover:bg-surface-inset">
                    <span class="flex items-center gap-md font-label text-[14px] font-medium text-on-surface">
                        <?= icon('assignment', false, 'h-5 w-5 shrink-0 text-on-surface-variant') ?>
                        <span>Laporan Aktif</span>
                    </span>
                    <span class="flex items-center gap-xs font-label text-[13px] font-semibold text-primary">
                        <span><?= e($activeReports) ?> tiket</span>
                        <svg class="h-4 w-4 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                </a>
            </li>
            <li>
                <a href="<?= e(route('my-reports', ['tab' => 'selesai'])) ?>" class="flex min-h-[52px] items-center justify-between gap-md px-lg py-sm transition-colors hover:bg-surface-inset">
                    <span class="flex items-center gap-md font-label text-[14px] font-medium text-on-surface">
                        <?= icon('check_circle', false, 'h-5 w-5 shrink-0 text-on-surface-variant') ?>
                        <span>Laporan Selesai</span>
                    </span>
                    <span class="flex items-center gap-xs font-label text-[13px] font-medium text-on-surface-variant">
                        <span><?= e($validReports) ?> valid</span>
                        <svg class="h-4 w-4 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                </a>
            </li>
            <li>
                <a href="<?= e(route('reports.index')) ?>" class="flex min-h-[52px] items-center justify-between gap-md px-lg py-sm transition-colors hover:bg-surface-inset">
                    <span class="flex items-center gap-md font-label text-[14px] font-medium text-on-surface">
                        <?= icon('groups', false, 'h-5 w-5 shrink-0 text-on-surface-variant') ?>
                        <span>Konfirmasi Diberikan</span>
                    </span>
                    <span class="flex items-center gap-xs font-label text-[13px] font-medium text-on-surface-variant">
                        <span><?= e($confirmationsCount) ?> dukungan</span>
                        <svg class="h-4 w-4 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </span>
                </a>
            </li>
            <li>
                <a href="<?= e(route('report.direct.create')) ?>" class="flex min-h-[52px] items-center justify-between gap-md px-lg py-sm transition-colors hover:bg-surface-inset">
                    <span class="flex items-center gap-md font-label text-[14px] font-medium text-on-surface">
                        <?= icon('add', false, 'h-5 w-5 shrink-0 text-on-surface-variant') ?>
                        <span>Buat Laporan Kerusakan</span>
                    </span>
                    <svg class="h-4 w-4 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </li>
            <li>
                <form method="POST" action="<?= e(route('logout')) ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="flex min-h-[52px] w-full items-center justify-between gap-md px-lg py-sm text-left font-label text-[14px] font-semibold text-accent transition-colors hover:bg-accent-container/40">
                        <span class="flex items-center gap-md">
                            <?= icon('logout', false, 'h-5 w-5 shrink-0') ?>
                            <span>Keluar Akun</span>
                        </span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                    </button>
                </form>
            </li>
        </ul>
    </section>
<?php component_close(); ?>
