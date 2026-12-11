<?php extract(\App\Support\View::props($__props, ['report', 'user' => null])); ?>
<?php
    $isReporter = $user && $report->reporter_id === $user->id;
    $supporters = $report->confirmationsCount();
?>
<article <?= $attributes->class(['card flex flex-col gap-md p-lg', 'border-accent/45' => $report->is_urgent && $report->isOpen()]) ?>>
    <div class="flex items-start justify-between gap-md">
        <div class="flex min-w-0 items-start gap-sm">
            <span class="mt-[2px] inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-inset text-on-surface-variant">
                <?= icon($report->categoryIcon(), false, 'h-5 w-5') ?>
            </span>
            <div class="flex min-w-0 flex-col gap-[2px]">
                <span class="font-code text-code-sm text-on-surface-variant">#<?= e($report->number) ?> · <?= e($report->categoryLabel()) ?></span>
                <h3 class="card-title"><?= e($report->description) ?></h3>
            </div>
        </div>
        <?= component('stamp', ['status' => $report->stamp(), 'class' => 'shrink-0']) ?>
    </div>
    <p class="meta"><?= e($report->room->code) ?>, <?= e($report->room->name) ?> (<?= e($report->room->building->name) ?>)</p>
    <?php if ($report->status === \App\Models\Report::DITOLAK): ?>
        <div class="alert-banner py-sm text-[13px]">
            <strong>Alasan penolakan:</strong> <?= e($report->reject_reason) ?>.
            <?php if ($report->rejected_at): ?>
                <span class="block text-[12px] opacity-85">Ditutup <?= e(\App\Support\Format::date($report->rejected_at)) ?> · Tidak dihitung ke kuota sertifikat</span>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="flex flex-wrap items-center justify-between gap-sm border-t border-outline-variant pt-md">
        <div class="flex flex-wrap items-center gap-sm">
            <?php if ($user): ?>
                <span class="meta"><?= e($isReporter ? 'Pelapor' : 'Pendukung Laporan') ?> · <?= e($supporters) ?> konfirmasi</span>
            <?php else: ?>
                <span class="meta"><?= e($supporters) ?> konfirmasi</span>
            <?php endif; ?>
        </div>
        <a href="<?= e(route('reports.show', $report)) ?>" class="link" aria-label="Lihat detail laporan <?= e($report->number) ?>">Lihat detail</a>
    </div>
</article>
