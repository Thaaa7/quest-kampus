<?php
    use App\Support\Format;
    $threshold = config('urgent.threshold');
    $window = config('urgent.window_minutes');
    $progressPct = min(100, (int) round(($recent / max(1, $threshold)) * 100));
?>
<?php component_open('layouts.mobile', ['title' => 'Konfirmasi Laporan', 'heading' => 'Konfirmasi Laporan', 'subtitle' => $report->room->code.' · '.$report->room->name, 'back' => route('reports.index'), 'back-label' => 'Semua Laporan', 'nav' => 'semua']); ?>
    <article class="mx-card flex flex-col gap-md p-lg">
        <div class="flex flex-wrap items-center justify-between gap-sm">
            <span class="font-code text-code-sm text-on-surface-variant"><?= e($report->categoryLabel()) ?></span>
            <?= component('stamp', ['status' => $report->stamp()]) ?>
        </div>
        <h2 class="card-title text-[20px]"><?= e($report->description) ?></h2>
        <p class="meta"><?= e($report->room->code) ?> · <?= e($report->room->name) ?> · Dilaporkan <?= e(Format::time($report->created_at)) ?> (<?= e($report->reporter->name) ?>)</p>
        <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                data-lightbox-src="<?= e(route('photo', [$report, 'before'])) ?>"
                data-lightbox-title="Foto kerusakan <?= e($report->room->code) ?>"
                data-lightbox-caption="<?= e($report->description) ?>">
            <img src="<?= e(route('photo', [$report, 'before'])) ?>" alt="Foto kondisi kerusakan sebelum diperbaiki" class="aspect-[4/3] w-full object-cover">
            <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><?= icon('zoom_in', false, 'h-4 w-4') ?> Perbesar</span>
        </button>
    </article>

    <?php component_open('wave-card', ['tone' => $report->is_urgent ? 'red' : 'blue', 'padding' => 'p-lg sm:p-xl']); ?>
        <div class="flex flex-col gap-sm">
            <div class="flex items-center justify-between gap-sm">
                <span class="font-label text-[15px] font-bold text-on-surface"><?= e($recent) ?> / <?= e($threshold) ?> konfirmasi dalam <?= e($window) ?> menit</span>
                <span class="pill-muted font-code"><?= e($report->confirmations_count) ?> total</span>
            </div>
            <p class="font-caption text-caption text-on-surface-variant">
                <?php if ($report->is_urgent): ?>
                    Laporan ini sudah berstatus <strong>Prioritas Mendesak</strong> dan disematkan di urutan teratas antrean teknisi.
                <?php else: ?>
                    Bila mencapai <?= e($threshold) ?> konfirmasi dalam <?= e($window) ?> menit, tiket naik otomatis menjadi <strong>Prioritas Mendesak</strong>.
                <?php endif; ?>
            </p>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e($progressPct) ?>" aria-label="Progres konfirmasi prioritas mendesak">
                <div class="h-full rounded-full <?= e($report->is_urgent ? 'bg-accent' : 'bg-primary') ?> transition-all" style="width: <?= e($progressPct) ?>%"></div>
            </div>
        </div>
    <?php component_close(); ?>

    <div class="flex flex-col gap-md">
        <?php if ($confirmed): ?>
            <div class="notice-success flex items-center gap-sm" role="status">
                <?= icon('check_circle', false, 'h-5 w-5') ?>
                <span>Anda sudah mengonfirmasi masalah ini sebagai Pendukung Laporan.</span>
            </div>
        <?php elseif (! $report->isOpen()): ?>
            <div class="notice-info">Laporan ini sudah ditutup (<?= e($report->stamp()) ?>).</div>
        <?php else: ?>
            <form method="POST" action="<?= e(route('reports.confirm', $report)) ?>" data-submitting="Mengonfirmasi…">
                <?= csrf_field() ?>
                <button type="submit" class="mx-cta w-full">Konfirmasi Masalah Ini</button>
            </form>
        <?php endif; ?>

        <?php if ($report->isOpen()): ?>
            <a href="<?= e(route('report.direct.create', ['ruangan' => $report->room_id, 'beda' => $report->category])) ?>" class="btn-secondary w-full">
                Masalahnya berbeda? Buat laporan baru
            </a>
        <?php endif; ?>
    </div>

    <?php if (count($supporters) > 0): ?>
        <section class="flex flex-col gap-sm">
            <h2 class="field-label">Pendukung Laporan Terbaru</h2>
            <div class="flex flex-wrap gap-xs">
                <?php foreach ($supporters as $supporter): ?>
                    <span class="pill-muted"><?= e($supporter->name) ?></span>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php slot('after'); ?>
        <?= component('photo-lightbox', []) ?>
    <?php endslot(); ?>
<?php component_close(); ?>
