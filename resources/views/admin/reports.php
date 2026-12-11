<?php
    use App\Models\Report;
    use App\Support\Format;

    $tabs = [
        'ditolak' => ['Ditolak / Bodong', $counts['ditolak']],
        'aktif' => ['Semua Aktif', $counts['aktif']],
        'selesai' => ['Selesai', $counts['selesai']],
    ];
?>
<?php component_open('layouts.admin', ['title' => 'Audit Laporan', 'active' => 'reports', 'flush-top' => true]); ?>
    <?php slot('hero'); ?>
        <section class="mx-header" aria-label="Header Audit Laporan">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto max-w-[1280px] px-lg pt-lg lg:px-xl">
                <div class="flex flex-wrap items-start justify-between gap-md">
                    <div class="min-w-0">
                        <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Audit Laporan &amp; Peninjauan Bodong</h1>
                        <p class="mt-[2px] font-caption text-[13px] text-white/80">Tinjau laporan yang ditutup teknisi sebagai laporan bodong, pulihkan jika keliru, atau tolak laporan spam aktif.</p>
                    </div>
                    <button type="button" data-dialog-open="export-reports-dialog" class="btn-brand-ghost btn-sm shrink-0">
                        <?= icon('download', false, 'h-4 w-4') ?> Unduh Rekap
                    </button>
                </div>

                <div class="mt-md grid grid-cols-3" role="tablist" aria-label="Tab audit laporan">
                    <?php foreach ($tabs as $key => [$label, $count]): ?>
                        <?php $isTab = $tab === $key; ?>
                        <a href="<?= e(route('admin.reports', ['tab' => $key])) ?>" role="tab"
                           aria-selected="<?= e($isTab ? 'true' : 'false') ?>"
                           class="<?= cls(['flex min-h-[46px] items-center justify-center gap-xs border-b-[3px] px-xs font-label text-[13px] transition-colors sm:text-[14px]', 'border-white font-semibold text-white' => $isTab, 'border-transparent font-medium text-white/75 hover:text-white' => ! $isTab]) ?>">
                            <span class="truncate"><?= e($label) ?></span>
                            <span class="rounded-full bg-white/20 px-[7px] py-[1px] font-code text-[11px] font-semibold text-white"><?= e($count) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endslot(); ?>

    <div class="grid items-start gap-xl lg:grid-cols-[360px_1fr]">
        
        <section class="flex min-w-0 flex-col gap-sm" aria-label="Daftar laporan untuk diaudit">
            <?php if (count($queue) > 0): foreach ($queue as $item): ?>
                <?php $isSelected = $selected && $selected->id === $item->id; ?>
                <a href="<?= e(route('admin.reports', ['tab' => $tab, 'pilih' => $item->number])) ?>"
                   class="<?= cls(['mx-card mx-card-link flex flex-col gap-xs p-md', 'border-primary ring-2 ring-primary/15' => $isSelected]) ?>">
                    <div class="flex items-center justify-between gap-xs">
                        <span class="font-code text-code-sm font-bold text-primary">#<?= e($item->number) ?></span>
                        <?= component('stamp', ['status' => $item->stamp()]) ?>
                    </div>
                    <p class="font-label text-label font-semibold text-on-surface line-clamp-2"><?= e($item->description) ?></p>
                    <span class="meta"><?= e($item->room->code) ?> · <?= e($item->reporter->name) ?></span>
                    <?php if ($item->reject_reason): ?>
                        <span class="font-caption text-[12px] text-accent"><?= e($item->reject_reason) ?></span>
                    <?php elseif ($item->flagged_reason): ?>
                        <span class="font-caption text-[12px] text-secondary"><?= e($item->flagged_reason) ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; else: ?>
                <div class="panel p-xl text-center meta">
                    Tidak ada laporan pada tab ini.
                </div>
            <?php endif; ?>
        </section>

        
        <section class="mx-card flex min-w-0 flex-col gap-lg p-lg sm:p-xl">
            <?php if ($selected): ?>
                <div class="flex flex-wrap items-start justify-between gap-md border-b border-outline-variant pb-md">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-sm mb-xs">
                            <span class="font-code text-[16px] font-bold text-primary">#<?= e($selected->number) ?></span>
                            <?= component('stamp', ['status' => $selected->stamp(), 'size' => 'lg']) ?>
                        </div>
                        <h2 class="font-headline text-[20px] font-bold text-on-surface"><?= e($selected->description) ?></h2>
                        <p class="meta mt-xs"><?= e($selected->room->code) ?>, <?= e($selected->room->name) ?> · <?= e($selected->room->building->name) ?></p>
                    </div>
                    <div class="panel px-md py-sm text-left sm:text-right">
                        <span class="meta block">Rekam Jejak Pelapor (<?= e($selected->reporter->name) ?>)</span>
                        <span class="font-code text-code-sm font-bold text-success"><?= e($history['valid']) ?> valid</span>
                        <span class="meta">·</span>
                        <span class="font-code text-code-sm font-bold text-accent"><?= e($history['rejected']) ?> ditolak</span>
                    </div>
                </div>

                <div class="grid gap-md sm:grid-cols-2">
                    <figure class="flex flex-col gap-xs">
                        <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                                data-lightbox-src="<?= e(route('photo', [$selected, 'before'])) ?>"
                                data-lightbox-title="Foto Before #<?= e($selected->number) ?>"
                                data-lightbox-caption="<?= e($selected->description) ?>">
                            <img src="<?= e(route('photo', [$selected, 'before'])) ?>" alt="Foto Before dari pelapor" class="aspect-[4/3] w-full object-cover">
                            <span class="absolute left-sm top-sm rounded-full bg-black/70 px-sm py-[2px] font-label text-[11px] font-semibold text-white backdrop-blur-sm">Before</span>
                            <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><?= icon('zoom_in', false, 'h-4 w-4') ?> Perbesar</span>
                        </button>
                        <figcaption class="meta">Foto Before (Pelapor · <?= e(Format::date($selected->created_at)) ?>)</figcaption>
                    </figure>

                    <?php if ($selected->photo_rejection || $selected->photo_after): ?>
                        <?php $rightPhoto = $selected->photo_after ? route('photo', [$selected, 'after']) : route('photo', [$selected, 'rejection']); ?>
                        <figure class="flex flex-col gap-xs">
                            <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                                    data-lightbox-src="<?= e($rightPhoto) ?>"
                                    data-lightbox-title="Foto Bukti Teknisi #<?= e($selected->number) ?>">
                                <img src="<?= e($rightPhoto) ?>" alt="Foto bukti teknisi" class="aspect-[4/3] w-full object-cover">
                                <span class="absolute left-sm top-sm rounded-full <?= e($selected->photo_after ? 'bg-success' : 'bg-black/70 backdrop-blur-sm') ?> px-sm py-[2px] font-label text-[11px] font-semibold text-white"><?= e($selected->photo_after ? 'After' : 'Lapangan') ?></span>
                                <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><?= icon('zoom_in', false, 'h-4 w-4') ?> Perbesar</span>
                            </button>
                            <figcaption class="meta"><?= e($selected->photo_after ? 'Foto After Perbaikan' : 'Foto Bukti Kondisi Lapangan') ?></figcaption>
                        </figure>
                    <?php else: ?>
                        <div class="panel flex items-center justify-center p-lg text-center meta">
                            Tidak ada foto tambahan dari teknisi.
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($selected->status === Report::DITOLAK): ?>
                    <div class="alert-banner flex flex-col gap-xs">
                        <span class="font-bold">Laporan Ditutup oleh <?= e($selected->rejector?->name ?? 'Sistem') ?></span>
                        <p class="text-[14px]">Alasan: <strong><?= e($selected->reject_reason) ?></strong></p>
                        <?php if ($selected->technician_note): ?>
                            <p class="text-[13px]">Catatan pemeriksaan: <?= e($selected->technician_note) ?></p>
                        <?php endif; ?>
                    </div>

                    <form method="POST" action="<?= e(route('admin.reports.restore', $selected)) ?>" class="panel flex flex-col gap-md p-lg" data-submitting="Memulihkan laporan…">
                        <?= csrf_field() ?>
                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                        <div>
                            <h3 class="field-label font-semibold">Koreksi Audit: Pulihkan Laporan</h3>
                            <p class="meta">Jika penolakan oleh teknisi dinilai keliru, pulihkan status laporan kembali ke Menunggu agar masuk antrean teknisi.</p>
                        </div>
                        <div class="flex flex-col gap-xs">
                            <label for="audit_note" class="field-label">Catatan Audit (opsional)</label>
                            <input id="audit_note" name="audit_note" maxlength="500" placeholder="Contoh: Kerusakan masih terjadi saat dicek ulang, dipulihkan ke antrean" class="input">
                        </div>
                        <button type="submit" class="mx-cta mt-xs self-start">Pulihkan Laporan ke Antrean</button>
                    </form>
                <?php elseif ($selected->isOpen()): ?>
                    <form method="POST" action="<?= e(route('admin.reports.reject', $selected)) ?>" class="panel flex flex-col gap-md p-lg" data-submitting="Menolak laporan…">
                        <?= csrf_field() ?>
                        <input type="hidden" name="tab" value="<?= e($tab) ?>">
                        <div>
                            <h3 class="field-label font-semibold text-accent">Tindakan Audit: Tolak Laporan Aktif (Spam / Tidak Valid)</h3>
                            <p class="meta">Tutup laporan ini bila terbukti duplikat, palsu, atau tidak relevan.</p>
                        </div>
                        <div class="flex flex-col gap-xs">
                            <label for="admin_reject_reason" class="field-label">Alasan Penolakan</label>
                            <select id="admin_reject_reason" name="reason" required class="<?= cls(['input', 'input-error' => $errors->reject->has('reason')]) ?>">
                                <option value="">Pilih alasan...</option>
                                <?php foreach ($reasons as $reason): ?>
                                    <option value="<?= e($reason) ?>"><?= e($reason) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($errors->reject->has('reason')): ?>
                                <p class="field-error"><?= e($errors->reject->first('reason')) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-col gap-xs">
                            <label for="admin_reject_note" class="field-label">Catatan Audit (opsional)</label>
                            <textarea id="admin_reject_note" name="note" rows="2" maxlength="500" class="input" placeholder="Catatan tambahan audit admin"></textarea>
                        </div>
                        <button type="submit" class="btn-danger mt-xs self-start font-bold uppercase tracking-[0.03em]">Tolak Laporan</button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <p class="py-2xl text-center meta">Pilih salah satu laporan di panel kiri untuk melihat detail audit.</p>
            <?php endif; ?>
        </section>
    </div>

    <?php slot('after'); ?>
        <?= component('photo-lightbox', []) ?>
    <?php endslot(); ?>
<?php component_close(); ?>
