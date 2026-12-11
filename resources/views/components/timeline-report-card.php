<?php extract(\App\Support\View::props($__props, ['report', 'href' => null, 'showRightMeta' => true])); ?>
<?php
    $url = $href ?? route('reports.show', $report);
    $tone = $report->tone();
    $status = $report->stamp();
    $rightText = match (true) {
        $report->status === 'selesai' => 'Foto After tersedia',
        $report->status === 'ditolak' => $report->reject_reason ?: 'Ditolak',
        $report->status === 'sedang_dikerjakan' => $report->technician?->name ?? 'Sedang ditangani',
        $report->confirmationsCount() > 0 => $report->confirmationsCount().' konfirmasi',
        default => 'Baru masuk',
    };
    $timeDisplay = \App\Support\Format::time($report->created_at);
    $dateDisplay = \App\Support\Format::date($report->created_at);
    $showNumber = auth()?->role !== \App\Models\User::MAHASISWA;
?>
<a href="<?= e($url) ?>" <?= $attributes->class(['group mx-card mx-card-link flex items-start gap-md p-md sm:p-lg tone-'.$tone]) ?>>
    <span class="tone-chip mt-[2px] h-10 w-10 sm:h-11 sm:w-11" aria-hidden="true">
        <?= icon($report->categoryIcon(), false, 'h-5 w-5') ?>
    </span>
    <div class="flex min-w-0 flex-1 flex-col gap-[6px]">
        <div class="flex flex-wrap items-center gap-x-sm gap-y-xs">
            <?= component('stamp', ['status' => $status]) ?>
            <?php if ($showNumber): ?>
                <span class="font-code text-[12px] font-medium text-on-surface-variant">#<?= e($report->number) ?></span>
            <?php endif; ?>
            <span class="ml-auto font-caption text-[12px] text-on-surface-variant tabular-nums"><?= e($timeDisplay) ?> · <?= e($dateDisplay) ?></span>
        </div>
        <h3 class="line-clamp-2 font-label text-[15px] font-semibold leading-[22px] text-on-surface group-hover:text-primary"><?= e($report->description) ?></h3>
        <div class="flex flex-wrap items-center gap-x-sm gap-y-xs font-caption text-[12px] text-on-surface-variant">
            <span class="font-code font-semibold text-on-surface"><?= e($report->room->code) ?></span>
            <span class="min-w-0"><?= e($report->room->name) ?> · <?= e($report->room->building->name) ?></span>
            <?php if ($showRightMeta): ?>
                <span class="inline-flex items-center gap-[5px] sm:ml-auto">
                    <span class="tone-dot" aria-hidden="true"></span><?= e($rightText) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
</a>
