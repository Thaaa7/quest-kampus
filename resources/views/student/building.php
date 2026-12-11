<?php component_open('layouts.mobile', ['title' => $building->name, 'nav' => 'beranda', 'back' => route('beranda'), 'back-label' => 'Beranda', 'wide' => true]); ?>
    <?php component_open('wave-card', ['tone' => $summary['tone'], 'padding' => 'p-lg sm:p-xl']); ?>
        <div class="flex flex-col gap-lg sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col gap-xs">
                <div class="flex flex-wrap items-center gap-sm">
                    <span class="font-code text-[13px] font-bold text-on-surface-variant">GEDUNG <?= e($building->code) ?></span>
                    <span class="pill-muted"><?= e($summary['status_label']) ?></span>
                </div>
                <h1 class="font-headline text-[22px] sm:text-[24px] font-bold text-on-surface"><?= e($building->name) ?></h1>
                <p class="font-label text-label text-on-surface-variant">
                    <?= e(count($rooms)) ?> ruangan terdaftar · <?= e($summary['open']) ?> laporan terbuka
                </p>
            </div>
            <a href="<?= e(route('report.direct.create', ['gedung' => $building->id])) ?>" class="mx-cta w-full sm:w-auto shrink-0">
                <?= icon('add', false, 'h-5 w-5') ?> Buat Laporan di Gedung Ini
            </a>
        </div>
    <?php component_close(); ?>

    <section class="flex flex-col gap-md" aria-labelledby="daftar-ruangan-gedung">
        <div class="flex flex-col gap-xs sm:flex-row sm:items-end sm:justify-between">
            <h2 id="daftar-ruangan-gedung" class="section-title">Daftar Ruangan</h2>
            <span class="meta">Pilih ruangan untuk melihat laporan aktif atau melapor langsung.</span>
        </div>

        <?php if (count($rooms) === 0): ?>
            <div class="mx-card px-lg py-2xl text-center meta">Belum ada ruangan terdaftar di gedung ini.</div>
        <?php else: ?>
            <div class="grid grid-cols-1 gap-md sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($rooms as $room): ?>
                    <?php
                        $openCount = count($room->openReports);
                        $condStamp = match ($room->conditionStatus()) {
                            'mendesak' => 'mendesak',
                            'aktif' => 'ada_laporan',
                            default => 'normal',
                        };
                    ?>
                    <article class="mx-card mx-card-link flex flex-col justify-between gap-md p-lg">
                        <div class="flex flex-col gap-xs">
                            <div class="flex items-center justify-between gap-sm">
                                <span class="font-code text-code-sm font-bold text-primary"><?= e($room->code) ?></span>
                                <?= component('stamp', ['status' => $condStamp]) ?>
                            </div>
                            <h3 class="card-title text-[16px]"><?= e($room->name) ?></h3>
                            <p class="meta">
                                <?= e($room->floor !== null ? 'Lantai '.$room->floor : 'Semua lantai') ?> · <?= e($openCount) ?> laporan terbuka
                            </p>
                        </div>

                        <div class="mt-xs flex items-center gap-sm border-t border-outline-variant pt-md">
                            <a href="<?= e(route('rooms.show', $room)) ?>" class="btn-secondary btn-sm flex-1">Lihat Ruangan</a>
                            <a href="<?= e(route('report.direct.create', ['ruangan' => $room->id])) ?>" class="btn-primary btn-sm flex-1">Lapor</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php component_close(); ?>
