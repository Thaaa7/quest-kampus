<?php
    $hour = (int) now()->format('G');
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $totalOpen = array_sum(array_column($buildings, 'open'));
    $totalUrgent = array_sum(array_column($buildings, 'urgent'));
?>
<?php component_open('layouts.mobile', ['title' => 'Beranda Pelapor', 'nav' => 'beranda', 'wide' => true]); ?>
    
    <section class="flex items-center justify-between gap-sm" aria-label="Ringkasan lokasi dan pintasan">
        <a href="<?= e(route('reports.index')) ?>" class="inline-flex min-h-[40px] min-w-0 flex-1 items-center gap-sm rounded-full border border-outline-variant bg-surface px-md py-xs text-[13px] font-medium text-on-surface shadow-sm transition-colors hover:border-outline sm:max-w-[360px]">
            <svg class="h-4 w-4 shrink-0 text-primary" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>
            </svg>
            <span class="truncate">FTK Undiksha · <?= e(count($buildings)) ?> Gedung</span>
        </a>
        <div class="flex shrink-0 items-center gap-xs">
            <button type="button" data-dialog-open="export-reports-dialog" class="inline-flex h-10 shrink-0 items-center gap-xs rounded-full border border-outline-variant bg-surface px-sm font-label text-[12px] font-semibold text-primary shadow-sm transition-colors hover:border-primary sm:px-md" aria-label="Unduh rekap laporan">
                <?= icon('download', false, 'h-4 w-4 shrink-0') ?>
                <span class="hidden sm:inline">Unduh Rekap</span>
            </button>
            <a href="<?= e(route('reports.index')) ?>" class="flex h-10 w-10 items-center justify-center rounded-full border border-outline-variant bg-surface text-on-surface-variant shadow-sm transition-colors hover:border-outline hover:text-primary" aria-label="Cari laporan">
                <?= icon('search', false, 'h-5 w-5') ?>
            </a>
            <a href="<?= e(route('profile')) ?>" class="flex h-10 w-10 items-center justify-center rounded-full border border-outline-variant bg-surface text-on-surface-variant shadow-sm transition-colors hover:border-outline hover:text-primary" aria-label="Profil dan sertifikat">
                <?= icon('person', false, 'h-5 w-5') ?>
            </a>
        </div>
    </section>

    
    <section class="flex flex-col gap-md sm:gap-lg" aria-label="Aksi cepat pelaporan">
        <div class="mx-header rounded-2xl p-lg sm:p-xl">
            <svg class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="120" cy="70" r="85" />
            </svg>
            <svg class="pointer-events-none absolute -bottom-12 right-16 h-32 w-32 text-white/10" viewBox="0 0 160 160" fill="currentColor" aria-hidden="true">
                <circle cx="80" cy="80" r="70" />
            </svg>

            <div class="relative z-10 flex flex-col gap-md lg:flex-row lg:items-center lg:justify-between">
                <div class="flex max-w-[46ch] flex-col gap-xs">
                    <span class="font-label text-[12px] font-semibold text-white/80"><?= e($greeting) ?>, <?= e($user->name) ?></span>
                    <h1 class="font-headline text-[22px] font-bold leading-[28px] tracking-[-0.02em] sm:text-[26px] sm:leading-[32px]">Lapor Fasilitas Kampus</h1>
                    <p class="text-[13px] leading-[20px] text-white/85 sm:text-[14px]">Pantau kondisi ruangan &amp; laporkan kerusakan langsung ke teknisi Sarpras.</p>
                </div>

                <div class="grid grid-cols-4 gap-xs sm:gap-sm lg:w-[380px] lg:shrink-0">
                    <a href="<?= e(route('scan')) ?>" class="flex flex-col items-center justify-center gap-[5px] rounded-xl bg-white/15 px-xs py-sm text-center font-label text-[11px] font-semibold text-white backdrop-blur-sm transition-colors hover:bg-white/25 sm:text-[12px]">
                        <?= icon('qr_code_scanner', false, 'h-5 w-5') ?>
                        <span class="truncate">Pindai QR</span>
                    </a>
                    <a href="<?= e(route('report.direct.create')) ?>" class="flex flex-col items-center justify-center gap-[5px] rounded-xl bg-white/15 px-xs py-sm text-center font-label text-[11px] font-semibold text-white backdrop-blur-sm transition-colors hover:bg-white/25 sm:text-[12px]">
                        <?= icon('add', false, 'h-5 w-5') ?>
                        <span class="truncate">Lapor</span>
                    </a>
                    <a href="<?= e(route('my-reports')) ?>" class="flex flex-col items-center justify-center gap-[5px] rounded-xl bg-white/15 px-xs py-sm text-center font-label text-[11px] font-semibold text-white backdrop-blur-sm transition-colors hover:bg-white/25 sm:text-[12px]">
                        <?= icon('assignment', false, 'h-5 w-5') ?>
                        <span class="truncate">Aktivitas</span>
                    </a>
                    <a href="<?= e(route('profile')) ?>" class="flex flex-col items-center justify-center gap-[5px] rounded-xl bg-white/15 px-xs py-sm text-center font-label text-[11px] font-semibold text-white backdrop-blur-sm transition-colors hover:bg-white/25 sm:text-[12px]">
                        <?= icon('workspace_premium', false, 'h-5 w-5') ?>
                        <span class="truncate">Sertifikat</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="mx-card overflow-hidden">
            <div class="grid grid-cols-[1fr_1fr_auto] items-center divide-x divide-outline-variant px-md py-md sm:px-xl sm:py-lg">
                <div class="min-w-0 pr-sm sm:pr-lg">
                    <span class="meta block text-[11px]">Laporan Valid</span>
                    <span class="mt-[2px] inline-flex items-center gap-xs font-headline text-[15px] font-bold text-on-surface tabular-nums sm:text-[18px]">
                        <?= icon('check_circle', false, 'h-4 w-4 shrink-0 text-success') ?>
                        <span class="truncate"><?= e($validCount) ?> selesai</span>
                    </span>
                </div>
                <div class="min-w-0 px-sm sm:px-lg">
                    <span class="meta block text-[11px]">Laporan Kampus</span>
                    <div class="mt-[2px] flex flex-wrap items-center gap-x-sm gap-y-[2px]">
                        <span class="font-headline text-[15px] font-bold text-on-surface tabular-nums sm:text-[18px]"><?= e($totalOpen) ?> aktif</span>
                        <?php if ($totalUrgent > 0): ?>
                            <span class="inline-flex items-center rounded-full bg-accent-container px-sm py-[2px] font-label text-[11px] font-semibold text-on-accent-container"><?= e($totalUrgent) ?> mendesak</span>
                        <?php else: ?>
                            <span class="font-label text-[11px] font-semibold text-success">Normal</span>
                        <?php endif; ?>
                    </div>
                </div>
                <a href="<?= e(route('scan')) ?>" class="flex flex-col items-center justify-center gap-[3px] pl-sm text-primary transition-opacity hover:opacity-80 sm:pl-lg">
                    <?= icon('qr_code_scanner', false, 'h-6 w-6') ?>
                    <span class="whitespace-nowrap font-label text-[11px] font-semibold">Pindai QR</span>
                </a>
            </div>
            <a href="<?= e(route('profile')) ?>" class="mx-strip flex items-center justify-between gap-sm px-lg py-sm text-[12px] font-semibold transition-opacity hover:opacity-95 sm:text-[13px]">
                <span class="flex min-w-0 items-center gap-sm">
                    <?= icon('workspace_premium', false, 'h-4 w-4 shrink-0') ?>
                    <span class="truncate">Lihat progres &amp; klaim E-Sertifikat SKP di sini</span>
                </span>
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        </div>
    </section>

    
    <section class="mx-card flex items-center gap-md p-lg sm:gap-lg" aria-labelledby="cta-lapor-judul">
        <div class="relative hidden h-[88px] w-[88px] shrink-0 items-center justify-center rounded-2xl bg-primary-container text-primary min-[360px]:flex sm:h-[104px] sm:w-[104px]" aria-hidden="true">
            <?= icon('handyman', false, 'h-11 w-11') ?>
            <span class="absolute -right-1.5 -top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-primary text-on-primary shadow-sm ring-2 ring-surface">
                <?= icon('add', false, 'h-4 w-4') ?>
            </span>
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-xs">
            <h2 id="cta-lapor-judul" class="font-headline text-[17px] font-bold leading-snug text-on-surface sm:text-[19px]">Ada fasilitas ruangan rusak?</h2>
            <p class="font-body text-[13px] leading-[20px] text-on-surface-variant sm:text-[14px]">Laporkan langsung dengan memilih gedung dan ruangan.</p>
            <a href="<?= e(route('report.direct.create')) ?>" class="mx-cta btn-sm mt-xs w-full sm:w-auto sm:self-start">
                Buat Laporan Baru
            </a>
        </div>
    </section>

    
    <div class="grid items-start gap-xl lg:grid-cols-[minmax(0,1fr)_380px]">
        <div class="flex min-w-0 flex-col gap-xl">
            <?php if ($latest): ?>
                <section class="flex flex-col gap-md" aria-labelledby="laporan-terbaru-anda">
                    <div class="flex items-end justify-between gap-md">
                        <h2 id="laporan-terbaru-anda" class="section-title">Laporan Aktif Anda</h2>
                        <a href="<?= e(route('my-reports')) ?>" class="link shrink-0 whitespace-nowrap text-[13px] no-underline hover:underline">Lihat semua</a>
                    </div>
                    <?= component('timeline-report-card', ['report' => $latest]) ?>
                </section>
            <?php endif; ?>

            <section class="flex flex-col gap-md" aria-labelledby="aktivitas-kampus-judul">
                <div class="flex items-end justify-between gap-md">
                    <h2 id="aktivitas-kampus-judul" class="section-title">Aktivitas Kampus</h2>
                    <a href="<?= e(route('reports.index')) ?>" class="link shrink-0 whitespace-nowrap text-[13px] no-underline hover:underline">Semua laporan</a>
                </div>
                <?php if (count($activity) === 0): ?>
                    <div class="mx-card flex flex-col items-center gap-sm px-lg py-2xl text-center">
                        <span class="tone-chip tone-green h-11 w-11"><?= icon('check_circle', false, 'h-6 w-6') ?></span>
                        <p class="font-label text-label font-semibold">Belum ada aktivitas laporan</p>
                        <p class="meta">Laporan baru dari seluruh kampus akan muncul di sini.</p>
                    </div>
                <?php else: ?>
                    <div class="flex flex-col gap-sm">
                        <?php foreach ($activity as $item): ?>
                            <?= component('timeline-report-card', ['report' => $item]) ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <section class="flex flex-col gap-md lg:sticky lg:top-[84px]" aria-labelledby="status-gedung-judul">
            <div class="flex items-end justify-between gap-md">
                <h2 id="status-gedung-judul" class="section-title">Kondisi Gedung</h2>
                <span class="meta whitespace-nowrap"><?= e(count($buildings)) ?> gedung</span>
            </div>
            <div class="mx-card overflow-hidden">
                <div class="flex flex-wrap items-center gap-x-lg gap-y-xs border-b border-outline-variant bg-surface-inset px-lg py-sm font-caption text-[12px] text-on-surface-variant">
                    <span class="inline-flex items-center gap-[6px]"><span class="tone-dot tone-amber"></span><strong class="font-semibold text-on-surface"><?= e($totalOpen) ?></strong> laporan aktif</span>
                    <span class="inline-flex items-center gap-[6px]"><span class="tone-dot tone-red"></span><strong class="font-semibold text-on-surface"><?= e($totalUrgent) ?></strong> mendesak</span>
                </div>
                <ul class="divide-y divide-outline-variant">
                    <?php foreach ($buildings as $b): ?>
                        <li>
                            <a href="<?= e(route('buildings.show', $b['id'])) ?>" class="tone-<?= e($b['tone']) ?> group flex min-h-[60px] items-center gap-md px-lg py-sm transition-colors duration-state-change hover:bg-surface-inset">
                                <span class="tone-chip h-10 min-w-10 px-xs font-code text-[12px] font-bold"><?= e(mb_substr($b['code'], 0, 6)) ?></span>
                                <span class="flex min-w-0 flex-1 flex-col">
                                    <span class="truncate font-label text-[14px] font-semibold text-on-surface group-hover:text-primary"><?= e($b['name']) ?></span>
                                    <span class="font-caption text-[12px] text-on-surface-variant"><?= e($b['rooms']) ?> ruangan · <span class="tone-text font-medium"><?= e($b['status_label']) ?></span></span>
                                </span>
                                <?php if ($b['open'] > 0): ?>
                                    <span class="rounded-full bg-surface-inset px-sm py-[2px] font-code text-[12px] font-semibold text-on-surface tabular-nums"><?= e($b['open']) ?></span>
                                <?php endif; ?>
                                <svg class="h-4 w-4 shrink-0 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    </div>
<?php component_close(); ?>
