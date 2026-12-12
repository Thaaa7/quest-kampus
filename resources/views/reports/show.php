<?php
    use App\Models\Report;
    use App\Support\Format;

    $room = $report->room;
    $beforeUrl = route('photo', [$report, 'before']);
    $afterUrl = $report->photo_after ? route('photo', [$report, 'after']) : null;
    $rejectionUrl = $report->photo_rejection ? route('photo', [$report, 'rejection']) : null;
    $backUrl = match ($user->role) {
        \App\Models\User::TEKNISI => route('technician.queue'),
        \App\Models\User::ADMIN => route('admin.reports'),
        default => route('reports.index'),
    };
    $showNumber = $user->role !== \App\Models\User::MAHASISWA;
?>
<?php component_open('layouts.mobile', ['title' => $showNumber ? 'Laporan #'.$report->number : 'Detail Laporan · '.$room->code, 'heading' => $showNumber ? '#'.$report->number : 'Detail Laporan', 'code-heading' => $showNumber, 'subtitle' => $room->code.' · '.$room->name, 'back' => $backUrl, 'back-label' => 'Kembali']); ?>
    <?php if (session('created')): ?>
        <div class="notice-success flex items-center gap-sm" role="status">
            <?= icon('check_circle', false, 'h-5 w-5') ?>
            <span>Laporan terkirim dan masuk antrean teknisi Sarpras.</span>
        </div>
    <?php endif; ?>

    
    <?php component_open('wave-card', ['tone' => $report->tone(), 'padding' => 'p-lg sm:p-xl']); ?>
        <div class="flex flex-col gap-md">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <div class="flex flex-wrap items-center gap-xs">
                    <?= component('stamp', ['status' => $report->stamp(), 'size' => 'lg']) ?>
                    <?php if ($role): ?>
                        <span class="pill-muted"><?= e($role) ?></span>
                    <?php endif; ?>
                </div>
                <span class="pill-muted font-code text-[12px]"><?= e($report->confirmations_count) ?> konfirmasi</span>
            </div>
            <div class="flex flex-col gap-xs">
                <h2 class="font-headline text-[20px] sm:text-[22px] font-bold leading-snug text-on-surface"><?= e($report->description) ?></h2>
                <p class="font-label text-label text-on-surface-variant"><?= e($room->code) ?>, <?= e($room->name) ?> · <?= e($room->location()) ?></p>
                <p class="flex items-center gap-xs font-caption text-caption text-on-surface-variant">
                    <?= icon($report->categoryIcon(), false, 'h-4 w-4 shrink-0') ?> <?= e($report->categoryLabel()) ?> · Dilaporkan oleh <?= e($report->reporter->name) ?>
                </p>
            </div>
            <?php if ($report->status !== Report::DITOLAK): ?>
                <?php
                    $stepIdx = match ($report->status) {
                        Report::SELESAI => 3,
                        Report::SEDANG_DIKERJAKAN => 2,
                        default => 1,
                    };
                    $steps = [1 => 'Dilaporkan', 2 => 'Dikerjakan', 3 => 'Selesai'];
                ?>
                <div class="border-t border-outline-variant pt-md">
                    <ol class="flex items-center gap-xs sm:gap-sm" aria-label="Tahapan penanganan laporan">
                        <?php foreach ($steps as $num => $stepLabel): ?>
                            <?php
                                $isDone = $stepIdx === 3 || $num < $stepIdx;
                                $isCurrent = $stepIdx !== 3 && $num === $stepIdx;
                            ?>
                            <li class="flex items-center gap-xs min-w-0">
                                <span class="<?= cls([
                                    'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full font-code text-[11px] font-bold',
                                    'bg-success text-white' => $isDone,
                                    'bg-primary text-on-primary ring-4 ring-primary/15' => $isCurrent,
                                    'border border-outline-variant bg-surface-inset text-on-surface-variant' => ! $isDone && ! $isCurrent,
                                ]) ?>">
                                    <?php if ($isDone): ?>
                                        <?= icon('check', false, 'h-3.5 w-3.5') ?>
                                    <?php else: ?>
                                        <?= e($num) ?>
                                    <?php endif; ?>
                                </span>
                                <span class="<?= cls([
                                    'truncate font-label text-[12px]',
                                    'font-semibold text-on-surface' => $isDone || $isCurrent,
                                    'text-on-surface-variant' => ! $isDone && ! $isCurrent,
                                ]) ?>"><?= e($stepLabel) ?></span>
                            </li>
                            <?php if ($num < 3): ?>
                                <li class="h-[2px] flex-1 rounded-full <?= e($num < $stepIdx || $stepIdx === 3 ? 'bg-success/60' : 'bg-outline-variant') ?>" aria-hidden="true"></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </ol>
                </div>
            <?php endif; ?>
        </div>
    <?php component_close(); ?>

    <?php if ($report->status !== Report::DITOLAK || $user->role !== \App\Models\User::MAHASISWA): ?>
        <a href="<?= e(route('reports.letter', $report)) ?>" class="btn-secondary w-full sm:w-auto sm:self-start">
            <?= icon('print', false, 'h-4 w-4') ?> Unduh Surat Laporan (PDF)
        </a>
    <?php endif; ?>

    <?php if ($report->status === Report::DITOLAK): ?>
        <div class="alert-banner flex flex-col gap-xs" role="alert">
            <span class="font-label text-[15px] font-bold">Laporan Ditutup sebagai Tidak Valid / Bodong</span>
            <p class="text-[14px]">Alasan: <strong><?= e($report->reject_reason) ?></strong></p>
            <?php if ($report->technician_note): ?>
                <p class="text-[13px] opacity-90">Catatan pemeriksaan: <?= e($report->technician_note) ?></p>
            <?php endif; ?>
            <?php if ($report->audit_note): ?>
                <p class="text-[13px] opacity-90">Catatan audit admin: <?= e($report->audit_note) ?></p>
            <?php endif; ?>
            <span class="text-[12px] opacity-80">Laporan berstatus ditolak tidak dihitung ke kuota klaim e-sertifikat.</span>
        </div>
    <?php endif; ?>

    
    <section class="flex flex-col gap-sm" aria-labelledby="foto-bukti-judul">
        <h2 id="foto-bukti-judul" class="section-title">Dokumentasi Foto</h2>
        <div class="<?= cls(['grid gap-md', 'sm:grid-cols-2' => $afterUrl || $rejectionUrl]) ?>">
            <figure class="mx-card flex flex-col gap-xs p-sm">
                <button type="button" class="group relative block overflow-hidden rounded-lg text-left"
                        data-lightbox-src="<?= e($beforeUrl) ?>"
                        <?php if ($afterUrl): ?> data-lightbox-before="<?= e($beforeUrl) ?>" data-lightbox-after="<?= e($afterUrl) ?>" data-lightbox-mode="before" <?php endif; ?>
                        data-lightbox-title="<?= e($showNumber ? 'Foto Before #'.$report->number : 'Foto Before · '.$room->code) ?>"
                        data-lightbox-caption="Before: <?= e($report->description) ?>">
                    <img src="<?= e($beforeUrl) ?>" alt="Foto kondisi sebelum perbaikan" class="aspect-[4/3] w-full rounded-lg object-cover">
                    <span class="absolute left-sm top-sm rounded-full bg-black/70 px-sm py-[2px] font-label text-[11px] font-semibold text-white backdrop-blur-sm">Before</span>
                    <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><?= icon('zoom_in', false, 'h-4 w-4') ?> Perbesar</span>
                </button>
                <figcaption class="px-xs pb-xs meta font-medium">Foto Before · <?= e(Format::time($report->created_at)) ?> (<?= e(Format::date($report->created_at)) ?>)</figcaption>
            </figure>

            <?php if ($afterUrl): ?>
                <figure class="mx-card flex flex-col gap-xs border-success/40 p-sm">
                    <button type="button" class="group relative block overflow-hidden rounded-lg text-left"
                            data-lightbox-src="<?= e($afterUrl) ?>"
                            data-lightbox-before="<?= e($beforeUrl) ?>"
                            data-lightbox-after="<?= e($afterUrl) ?>"
                            data-lightbox-mode="after"
                            data-lightbox-title="<?= e($showNumber ? 'Foto After #'.$report->number : 'Foto After · '.$room->code) ?>"
                            data-lightbox-caption="After: <?= e($report->technician_note ?: 'Perbaikan selesai') ?>">
                        <img src="<?= e($afterUrl) ?>" alt="Foto bukti setelah diperbaiki" class="aspect-[4/3] w-full rounded-lg object-cover">
                        <span class="absolute left-sm top-sm rounded-full bg-success px-sm py-[2px] font-label text-[11px] font-semibold text-white">After</span>
                        <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><?= icon('zoom_in', false, 'h-4 w-4') ?> Perbesar</span>
                    </button>
                    <figcaption class="px-xs pb-xs meta font-medium text-success">Foto After · Selesai <?= e(Format::date($report->resolved_at)) ?></figcaption>
                </figure>
            <?php elseif ($rejectionUrl): ?>
                <figure class="mx-card flex flex-col gap-xs border-accent/40 p-sm">
                    <button type="button" class="group relative block overflow-hidden rounded-lg text-left"
                            data-lightbox-src="<?= e($rejectionUrl) ?>"
                            data-lightbox-title="<?= e($showNumber ? 'Foto Bukti Lapangan #'.$report->number : 'Foto Bukti Lapangan · '.$room->code) ?>"
                            data-lightbox-caption="<?= e($report->reject_reason) ?>">
                        <img src="<?= e($rejectionUrl) ?>" alt="Foto bukti kondisi lapangan saat pemeriksaan" class="aspect-[4/3] w-full rounded-lg object-cover">
                        <span class="absolute left-sm top-sm rounded-full bg-black/70 px-sm py-[2px] font-label text-[11px] font-semibold text-white backdrop-blur-sm">Lapangan</span>
                        <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><?= icon('zoom_in', false, 'h-4 w-4') ?> Perbesar</span>
                    </button>
                    <figcaption class="px-xs pb-xs meta font-medium text-accent">Foto Pemeriksaan Lapangan</figcaption>
                </figure>
            <?php endif; ?>
        </div>
    </section>

    
    <section class="mx-card flex flex-col gap-md p-lg" aria-labelledby="linimasa-judul">
        <h2 id="linimasa-judul" class="section-title">Linimasa Penanganan</h2>
        <ol class="flex flex-col gap-md border-l-2 border-outline-variant pl-lg">
            <li class="relative">
                <span class="absolute -left-[22px] top-[5px] h-2.5 w-2.5 rounded-full bg-primary ring-4 ring-surface"></span>
                <p class="font-label text-label font-semibold text-on-surface">Laporan Dibuat</p>
                <p class="meta"><?= e(Format::longDate($report->created_at)) ?> · <?= e(Format::time($report->created_at)) ?> oleh <?= e($report->reporter->name) ?></p>
            </li>
            <?php if ($report->is_urgent && $report->urgent_at): ?>
                <li class="relative">
                    <span class="absolute -left-[22px] top-[5px] h-2.5 w-2.5 rounded-full bg-accent ring-4 ring-surface"></span>
                    <p class="font-label text-label font-semibold text-accent">Naik ke Prioritas Mendesak</p>
                    <p class="meta"><?= e(Format::longDate($report->urgent_at)) ?> · <?= e(Format::time($report->urgent_at)) ?> (mencapai ambang konfirmasi)</p>
                </li>
            <?php endif; ?>
            <?php if ($report->started_at): ?>
                <li class="relative">
                    <span class="absolute -left-[22px] top-[5px] h-2.5 w-2.5 rounded-full bg-secondary-fill ring-4 ring-surface"></span>
                    <p class="font-label text-label font-semibold text-on-surface">Mulai Dikerjakan Teknisi</p>
                    <p class="meta"><?= e(Format::longDate($report->started_at)) ?> · <?= e(Format::time($report->started_at)) ?> <?= e($report->technician ? 'oleh '.$report->technician->name : '') ?></p>
                </li>
            <?php endif; ?>
            <?php if ($report->resolved_at): ?>
                <li class="relative">
                    <span class="absolute -left-[22px] top-[5px] h-2.5 w-2.5 rounded-full bg-success ring-4 ring-surface"></span>
                    <p class="font-label text-label font-semibold text-success">Selesai Diperbaiki</p>
                    <p class="meta"><?= e(Format::longDate($report->resolved_at)) ?> · <?= e(Format::time($report->resolved_at)) ?> (durasi <?= e(Format::duration($report->ageSeconds())) ?>)</p>
                </li>
            <?php endif; ?>
            <?php if ($report->rejected_at): ?>
                <li class="relative">
                    <span class="absolute -left-[22px] top-[5px] h-2.5 w-2.5 rounded-full bg-accent ring-4 ring-surface"></span>
                    <p class="font-label text-label font-semibold text-accent">Ditutup sebagai Laporan Bodong</p>
                    <p class="meta"><?= e(Format::longDate($report->rejected_at)) ?> · <?= e(Format::time($report->rejected_at)) ?> <?= e($report->rejector ? 'oleh '.$report->rejector->name : '') ?></p>
                </li>
            <?php endif; ?>
        </ol>
        <?php if ($report->technician_note && $report->status === Report::SELESAI): ?>
            <div class="panel p-md">
                <span class="meta block">Catatan Teknisi:</span>
                <p class="font-label text-label text-on-surface mt-[2px]"><?= e($report->technician_note) ?></p>
            </div>
        <?php endif; ?>
    </section>

    <?php slot('after'); ?>
        <?= component('photo-lightbox', []) ?>
    <?php endslot(); ?>
<?php component_close(); ?>
