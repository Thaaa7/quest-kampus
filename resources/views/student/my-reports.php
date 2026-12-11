<?php
    $tabs = [
        'aktif' => 'Aktif',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];
?>
<?php component_open('layouts.mobile', ['title' => 'Laporan Saya', 'nav' => 'laporan', 'wide' => true, 'flush-top' => true]); ?>
    <?php slot('hero'); ?>
        <section class="mx-header" aria-label="Header Laporan Saya">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto max-w-[1280px] px-lg pt-lg md:px-xl">
                <div class="flex items-center justify-between gap-md">
                    <div class="min-w-0">
                        <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Laporan Saya</h1>
                        <p class="mt-[2px] font-caption text-[13px] text-white/80"><?= e($validCount) ?> laporan valid selesai tercatat</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-xs">
                        <button type="button" data-dialog-open="export-reports-dialog" class="btn-brand-ghost btn-sm">
                            <?= icon('download', false, 'h-4 w-4') ?> Unduh Rekap
                        </button>
                        <a href="<?= e(route('report.direct.create')) ?>" class="btn-brand-ghost btn-sm hidden sm:inline-flex">
                            <?= icon('add', false, 'h-4 w-4') ?> Buat Laporan
                        </a>
                    </div>
                </div>

                <div class="mt-md grid grid-cols-3" role="tablist" aria-label="Status laporan saya">
                    <?php foreach ($tabs as $key => $label): ?>
                        <?php $isTab = $tab === $key; ?>
                        <a href="<?= e(route('my-reports', ['tab' => $key])) ?>" role="tab" aria-selected="<?= e($isTab ? 'true' : 'false') ?>"
                           class="<?= cls(['flex min-h-[46px] items-center justify-center gap-xs border-b-[3px] px-xs font-label text-[13px] transition-colors sm:text-[14px]', 'border-white font-semibold text-white' => $isTab, 'border-transparent font-medium text-white/75 hover:text-white' => ! $isTab]) ?>">
                            <span class="truncate"><?= e($label) ?></span>
                            <span class="rounded-full bg-white/20 px-[7px] py-[1px] font-code text-[11px] font-semibold text-white"><?= e($counts[$key] ?? 0) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endslot(); ?>

    <?php if (count($reports) === 0): ?>
        <div class="mx-card flex flex-col items-center gap-md px-lg py-2xl text-center">
            <span class="flex h-20 w-20 items-center justify-center rounded-full bg-surface-inset text-on-surface-variant/60" aria-hidden="true">
                <?= icon('assignment', false, 'h-10 w-10') ?>
            </span>
            <div class="flex flex-col gap-xs">
                <p class="font-title text-title text-on-surface">Belum ada laporan pada tab ini</p>
                <p class="meta max-w-[42ch]">
                    <?php if ($tab === 'ditolak'): ?>
                        Tidak ada laporan Anda yang ditolak sebagai laporan tidak valid.
                    <?php elseif ($tab === 'selesai'): ?>
                        Laporan yang telah diperbaiki teknisi beserta foto Before/After akan tampil di sini.
                    <?php else: ?>
                        Pindai atau unggah stiker QR di ruangan kampus untuk mulai melaporkan kerusakan fasilitas.
                    <?php endif; ?>
                </p>
            </div>
            <a href="<?= e(route('report.direct.create')) ?>" class="mx-cta mt-xs w-full max-w-[320px]">
                Buat Laporan Baru
            </a>
        </div>
    <?php else: ?>
        <a href="<?= e(route('report.direct.create')) ?>" class="mx-cta w-full sm:hidden">
            Buat Laporan Baru
        </a>

        <div class="flex flex-col gap-sm">
            <?php foreach ($reports as $report): ?>
                <div class="flex flex-col gap-xs">
                    <?= component('timeline-report-card', ['report' => $report]) ?>
                    <?php if ($report->status === \App\Models\Report::DITOLAK): ?>
                        <div class="alert-banner py-sm text-[13px]">
                            <strong>Alasan teknisi:</strong> <?= e($report->reject_reason) ?>
                            <?php if ($report->technician_note): ?>
                                <span class="block text-[12px] opacity-85"><?= e($report->technician_note) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="pt-sm">
            <?= e($reports->links()) ?>
        </div>
    <?php endif; ?>
<?php component_close(); ?>
