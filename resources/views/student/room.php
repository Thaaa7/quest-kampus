<?php
    use App\Support\Format;
    $viaQr = $viaQr ?? false;
    $backUrl = $viaQr ? route('beranda') : route('buildings.show', $room->building_id);
    $backLabel = $viaQr ? 'Beranda' : $room->building->name;
    $createUrl = $viaQr
        ? route('report.create', $room->qr_token)
        : route('report.direct.create', ['ruangan' => $room->id]);
?>
<?php component_open('layouts.mobile', ['title' => $room->code.' · '.$room->name, 'nav' => $viaQr ? 'pindai' : 'beranda', 'back' => $backUrl, 'back-label' => $backLabel]); ?>
    
    <?php component_open('wave-card', ['tone' => $room->conditionTone(), 'padding' => 'p-lg sm:p-xl']); ?>
        <div class="flex flex-wrap items-start justify-between gap-md">
            <div class="flex flex-col gap-xs">
                <span class="font-code text-[13px] font-bold text-on-surface-variant"><?= e($room->code) ?></span>
                <h1 class="font-headline text-[22px] sm:text-[24px] font-bold text-on-surface"><?= e($room->name) ?></h1>
                <p class="font-label text-label text-on-surface-variant"><?= e($room->location()) ?></p>
            </div>
            <span class="pill-muted"><?= e($room->conditionLabel()) ?></span>
        </div>
        <div class="mt-lg flex flex-col gap-md border-t border-outline-variant pt-md sm:flex-row sm:items-center sm:justify-between">
            <span class="font-caption text-[12px] text-on-surface-variant">
                <?= e($viaQr ? 'Terverifikasi via QR (sesi 30 menit)' : 'Akses dari Dashboard') ?> · <?= e(count($room->openReports)) ?> laporan terbuka
            </span>
            <a href="<?= e($createUrl) ?>" class="mx-cta btn-sm w-full sm:w-auto">
                <?= icon('add', false, 'h-4 w-4') ?> Laporkan Kerusakan Baru
            </a>
        </div>
    <?php component_close(); ?>

    <section class="flex flex-col gap-md" aria-labelledby="laporan-aktif-ruangan">
        <div class="flex items-center justify-between">
            <h2 id="laporan-aktif-ruangan" class="section-title">Laporan Aktif di Ruangan Ini</h2>
            <span class="font-code text-code-sm text-on-surface-variant"><?= e(count($room->openReports)) ?> aktif</span>
        </div>

        <?php if (count($room->openReports) === 0): ?>
            <div class="mx-card flex flex-col items-center gap-sm px-lg py-2xl text-center">
                <?= icon('check_circle', false, 'h-10 w-10 text-success') ?>
                <p class="font-label text-label font-semibold text-on-surface">Tidak ada laporan kerusakan terbuka</p>
                <p class="meta max-w-[40ch]">Jika menemukan kerusakan fasilitas di <?= e($room->code) ?>, tekan tombol Laporkan Kerusakan Baru di atas.</p>
            </div>
        <?php else: ?>
            <div class="flex flex-col gap-md">
                <?php foreach ($room->openReports as $report): ?>
                    <?php $alreadyConfirmed = in_array($report->id, $confirmedIds, true); ?>
                    <?php $isMine = $report->reporter_id === $user->id; ?>
                    <div class="flex flex-col gap-xs">
                        <?= component('timeline-report-card', ['report' => $report]) ?>
                        <div class="flex flex-wrap items-center justify-between gap-sm rounded-xl border border-outline-variant bg-surface-inset px-md py-xs sm:justify-end">
                            <?php if ($isMine): ?>
                                <span class="meta">Anda pembuat laporan ini</span>
                            <?php elseif ($alreadyConfirmed): ?>
                                <span class="pill-muted text-success">Sudah Anda konfirmasi</span>
                            <?php else: ?>
                                <a href="<?= e(route('reports.confirm.show', $report)) ?>" class="btn-secondary btn-sm">Konfirmasi Masalah Ini</a>
                            <?php endif; ?>
                            <a href="<?= e(route('reports.show', $report)) ?>" class="btn-ghost btn-sm">Lihat Detail</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if (count($history) > 0): ?>
        <section class="flex flex-col gap-md" aria-labelledby="riwayat-ruangan">
            <h2 id="riwayat-ruangan" class="section-title">Perbaikan Terakhir di Ruangan Ini</h2>
            <div class="flex flex-col gap-sm">
                <?php foreach ($history as $item): ?>
                    <a href="<?= e(route('reports.show', $item)) ?>" class="mx-card mx-card-link flex items-center justify-between gap-md p-md">
                        <div class="min-w-0">
                            <span class="font-code text-[12px] text-on-surface-variant"><?= e($item->categoryShort()) ?></span>
                            <p class="font-label text-label font-medium text-on-surface truncate"><?= e($item->description) ?></p>
                        </div>
                        <span class="meta shrink-0">Selesai <?= e(Format::date($item->resolved_at)) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
<?php component_close(); ?>
