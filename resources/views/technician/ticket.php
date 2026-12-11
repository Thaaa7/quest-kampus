<?php
    use App\Models\Report;
    use App\Support\Format;

    $room = $report->room;
    $supportersTotal = $report->confirmations_count;
    $beforeUrl = route('photo', [$report, 'before']);
    $afterUrl = $report->photo_after ? route('photo', [$report, 'after']) : null;
    $rejectionUrl = $report->photo_rejection ? route('photo', [$report, 'rejection']) : null;
?>
<?php component_open('layouts.technician', ['title' => 'Tiket #'.$report->number, 'active' => $report->status === Report::SEDANG_DIKERJAKAN ? 'dikerjakan' : ($report->status === Report::SELESAI ? 'selesai' : ($report->status === Report::DITOLAK ? 'ditolak' : 'antrean')), 'flush-top' => true]); ?>
    <?php slot('hero'); ?>
        <section class="mx-header py-lg" aria-label="Header Tiket">
            <svg class="pointer-events-none absolute -right-10 -top-10 h-40 w-40 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto flex max-w-[1280px] flex-wrap items-center justify-between gap-md px-lg lg:px-xl">
                <div class="flex min-w-0 flex-col gap-xs">
                    <a href="<?= e(route('technician.queue', ['tab' => $report->status])) ?>" class="inline-flex min-h-[36px] items-center gap-xs self-start font-label text-[13px] font-medium text-white/85 hover:text-white">
                        <?= icon('arrow_back', false, 'h-4 w-4') ?> Kembali ke Antrean
                    </a>
                    <div class="flex flex-wrap items-center gap-sm">
                        <h1 class="font-code text-[20px] font-bold leading-tight text-white sm:text-[24px]">#<?= e($report->number) ?></h1>
                        <span class="rounded-full bg-white/15 px-md py-[2px] font-label text-[12px] font-medium text-white"><?= e($room->code) ?> · <?= e($room->name) ?></span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-sm">
                    <?= component('stamp', ['status' => $report->stamp(), 'size' => 'lg']) ?>
                    <?php if ($report->urgent_at): ?>
                        <div class="flex flex-col items-end rounded-xl bg-white/15 px-md py-xs backdrop-blur-sm">
                            <?= component('stopwatch', ['since' => $report->urgent_at, 'until' => $report->resolved_at ?? $report->rejected_at, 'class' => 'text-[20px] font-bold text-white']) ?>
                            <span class="font-caption text-[11px] text-white/80">durasi mendesak</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endslot(); ?>

    <div class="grid items-start gap-xl lg:grid-cols-[1.15fr_0.85fr]">
        
        <section class="mx-card flex flex-col gap-lg p-lg sm:p-xl">
            <div class="flex flex-wrap items-start justify-between gap-md">
                <div class="flex flex-col gap-xs">
                    <span class="meta flex items-center gap-xs">
                        <?= icon($report->categoryIcon(), false, 'h-4 w-4') ?> <?= e($report->categoryLabel()) ?> · Dilaporkan <?= e(Format::time($report->created_at)) ?>
                    </span>
                    <h2 class="font-headline text-[21px] sm:text-[24px] font-bold leading-snug text-on-surface"><?= e($report->description) ?></h2>
                    <p class="font-label text-label text-on-surface-variant">
                        <?= e($room->code) ?>, <?= e($room->name) ?> · <?= e($room->location()) ?>
                    </p>
                    <a href="<?= e(route('technician.floorplans.index', ['ruang' => $room->id])) ?>" class="mt-xs inline-flex items-center gap-xs self-start link text-[13px] no-underline hover:underline">
                        <?= icon('qr_code_scanner', false, 'h-4 w-4') ?> Lihat di Denah
                    </a>
                    <p class="meta mt-xs">Pelapor: <strong><?= e($report->reporter->name) ?></strong> (<?= e($report->reporter->identifier) ?>) · <?= e($supportersTotal) ?> pendukung laporan</p>
                </div>
            </div>

            <?php if ($report->flagged_at): ?>
                <div class="alert-banner py-sm text-[13px]">
                    <strong>Penanda Sistem:</strong> <?= e($report->flagged_reason) ?>
                </div>
            <?php endif; ?>

            <?php if ($afterUrl): ?>
                <div class="grid gap-md sm:grid-cols-2">
                    <figure class="flex flex-col gap-xs">
                        <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                                data-lightbox-src="<?= e($beforeUrl) ?>" data-lightbox-before="<?= e($beforeUrl) ?>" data-lightbox-after="<?= e($afterUrl) ?>" data-lightbox-mode="before"
                                data-lightbox-title="Foto Before #<?= e($report->number) ?>" data-lightbox-caption="Before: <?= e($report->description) ?>">
                            <img src="<?= e($beforeUrl) ?>" alt="Foto sebelum perbaikan" class="aspect-[4/3] w-full object-cover">
                            <span class="absolute left-sm top-sm rounded-full bg-black/70 px-sm py-[2px] font-label text-[11px] font-semibold text-white backdrop-blur-sm">Before</span>
                            <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><?= icon('zoom_in', false, 'h-4 w-4') ?> Perbesar</span>
                        </button>
                        <figcaption class="meta">Foto Before</figcaption>
                    </figure>
                    <figure class="flex flex-col gap-xs">
                        <button type="button" class="group relative block overflow-hidden rounded-xl border border-success/40 text-left hover:border-success"
                                data-lightbox-src="<?= e($afterUrl) ?>" data-lightbox-before="<?= e($beforeUrl) ?>" data-lightbox-after="<?= e($afterUrl) ?>" data-lightbox-mode="after"
                                data-lightbox-title="Foto After #<?= e($report->number) ?>" data-lightbox-caption="After: <?= e($report->technician_note ?: 'Perbaikan selesai') ?>">
                            <img src="<?= e($afterUrl) ?>" alt="Foto setelah diperbaiki" class="aspect-[4/3] w-full object-cover">
                            <span class="absolute left-sm top-sm rounded-full bg-success px-sm py-[2px] font-label text-[11px] font-semibold text-white">After</span>
                            <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><?= icon('zoom_in', false, 'h-4 w-4') ?> Perbesar</span>
                        </button>
                        <figcaption class="meta font-semibold text-success">Foto After (Bukti Selesai)</figcaption>
                    </figure>
                </div>
                <?php if ($report->technician_note): ?>
                    <div class="panel p-md">
                        <span class="meta block">Catatan Perbaikan:</span>
                        <p class="font-label text-label text-on-surface"><?= e($report->technician_note) ?></p>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <figure class="flex flex-col gap-xs">
                    <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                            data-lightbox-src="<?= e($beforeUrl) ?>" data-lightbox-title="Foto kerusakan #<?= e($report->number) ?>" data-lightbox-caption="<?= e($report->description) ?>">
                        <img src="<?= e($beforeUrl) ?>" alt="Foto kerusakan dari pelapor" class="aspect-[4/3] w-full object-cover">
                        <span class="absolute left-sm top-sm rounded-full bg-black/70 px-sm py-[2px] font-label text-[11px] font-semibold text-white backdrop-blur-sm">Before</span>
                        <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><?= icon('zoom_in', false, 'h-4 w-4') ?> Perbesar Foto Before</span>
                    </button>
                    <figcaption class="meta">Foto Before dari <?= e($report->reporter->name) ?> (<?= e(Format::date($report->created_at)) ?> <?= e(Format::time($report->created_at)) ?>)</figcaption>
                </figure>
            <?php endif; ?>

            <?php if ($rejectionUrl): ?>
                <figure class="flex flex-col gap-xs">
                    <img src="<?= e($rejectionUrl) ?>" alt="Foto bukti kondisi lapangan saat pemeriksaan" class="aspect-[4/3] w-full rounded-xl border border-accent/40 object-cover">
                    <figcaption class="meta text-accent">Foto Bukti Kondisi Lapangan</figcaption>
                </figure>
            <?php endif; ?>
        </section>

        
        <div class="flex flex-col gap-lg">
            <?php if ($report->status === Report::MENUNGGU): ?>
                <?php component_open('wave-card', ['tone' => 'blue', 'padding' => 'p-lg sm:p-xl', 'class' => 'mx-card']); ?>
                    <div class="flex flex-col gap-md">
                        <div class="flex items-center gap-sm">
                            <span class="tone-chip tone-blue h-8 w-8 font-code text-[12px] font-bold">1</span>
                            <h2 class="section-title">Mulai Penanganan Tiket</h2>
                        </div>
                        <p class="font-label text-label text-on-surface-variant">Ubah status tiket menjadi Sedang Dikerjakan agar pelapor dan admin mengetahui tiket sedang diproses di lapangan.</p>
                        <form method="POST" action="<?= e(route('technician.start', $report)) ?>" class="mt-sm" data-submitting="Memulai pekerjaan…">
                            <?= csrf_field() ?>
                            <button type="submit" class="mx-cta w-full">Mulai Kerjakan</button>
                        </form>
                    </div>
                <?php component_close(); ?>
            <?php endif; ?>

            <?php if ($report->status === Report::SEDANG_DIKERJAKAN): ?>
                <?php component_open('wave-card', ['tone' => 'green', 'padding' => 'p-lg sm:p-xl', 'class' => 'mx-card']); ?>
                    <form id="resolve-form" method="POST" action="<?= e(route('technician.resolve', $report)) ?>" enctype="multipart/form-data" class="flex flex-col gap-md" data-require-file="photo_after" data-submitting="Menyimpan penyelesaian…">
                        <?= csrf_field() ?>
                        <div>
                            <div class="flex items-center gap-sm">
                                <span class="tone-chip tone-green h-8 w-8 font-code text-[12px] font-bold">1</span>
                                <h2 class="section-title text-on-surface">Konfirmasi Sudah Diperbaiki</h2>
                            </div>
                            <p class="font-caption text-caption text-on-surface-variant mt-xs">Tombol konfirmasi hanya aktif setelah Anda mengunggah Foto After sebagai bukti perbaikan.</p>
                        </div>

                        <?php if ($errors->any() && ! $errors->reject->any()): ?>
                            <div class="notice-error" role="alert">Unggah Foto After yang valid terlebih dahulu.</div>
                        <?php endif; ?>

                        <?= component('camera-field', ['name' => 'photo_after', 'label' => 'Foto Bukti Perbaikan (After)', 'button' => 'Ambil / Upload Foto After']) ?>

                        <div class="flex flex-col gap-xs">
                            <label for="technician_note" class="field-label">Catatan Perbaikan (opsional)</label>
                            <textarea id="technician_note" name="technician_note" rows="2" maxlength="500" class="input" placeholder="Contoh: Kapasitor AC diganti dan suhu kembali dingin normal"><?= e(old('technician_note')) ?></textarea>
                        </div>

                        <button type="submit" class="mx-cta mt-sm w-full">Konfirmasi Sudah Diperbaiki</button>
                    </form>
                <?php component_close(); ?>
            <?php endif; ?>

            <?php if ($report->isOpen()): ?>
                <?php component_open('wave-card', ['tone' => 'red', 'padding' => 'p-lg sm:p-xl', 'class' => 'mx-card']); ?>
                    <form method="POST" action="<?= e(route('technician.reject', $report)) ?>" enctype="multipart/form-data" class="flex flex-col gap-md" data-submitting="Menutup laporan…">
                        <?= csrf_field() ?>
                        <div>
                            <div class="flex items-center gap-sm">
                                <span class="tone-chip tone-red h-8 w-8 font-code text-[12px] font-bold">2</span>
                                <h2 class="section-title text-on-surface">Konfirmasi Laporan Bodong / Tidak Valid</h2>
                            </div>
                            <p class="font-caption text-caption text-on-surface-variant mt-xs">Tutup laporan secara langsung bila kerusakan tidak ditemukan di lokasi atau foto tidak sesuai. Keputusan dicatat ke Audit Admin.</p>
                        </div>

                        <div class="flex flex-col gap-xs">
                            <label for="reject_reason" class="field-label">Alasan Penolakan (wajib)</label>
                            <select id="reject_reason" name="reason" required class="<?= cls(['input', 'input-error' => $errors->reject->has('reason')]) ?>">
                                <option value="">Pilih alasan penolakan...</option>
                                <?php foreach ($rejectReasons as $reason): ?>
                                    <option value="<?= e($reason) ?>" <?= (old('reason') === $reason) ? 'selected' : '' ?>><?= e($reason) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if ($errors->reject->has('reason')): ?>
                                <p class="field-error"><?= e($errors->reject->first('reason')) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="flex flex-col gap-xs">
                            <label for="reject_note" class="field-label">Catatan Pemeriksaan Lapangan (opsional)</label>
                            <textarea id="reject_note" name="technician_note" rows="2" maxlength="500" class="input" placeholder="Contoh: Dicek pukul 13.15, semua unit AC berfungsi normal"></textarea>
                        </div>

                        <div class="flex flex-col gap-xs">
                            <label for="photo_rejection" class="field-label">Foto Bukti Kondisi Lapangan (opsional)</label>
                            <input id="photo_rejection" type="file" name="photo_rejection" accept="image/*" class="input py-xs text-[13px]">
                        </div>

                        <button type="submit" class="btn-danger mt-sm w-full font-bold uppercase tracking-[0.03em]">Tutup sebagai Laporan Bodong</button>
                    </form>
                <?php component_close(); ?>
            <?php elseif ($report->status === Report::DITOLAK): ?>
                <div class="alert-banner flex flex-col gap-xs">
                    <span class="font-bold">Laporan Ditutup (Bodong / Tidak Valid)</span>
                    <p class="text-[13px]">Alasan: <?= e($report->reject_reason) ?></p>
                    <?php if ($report->technician_note): ?>
                        <p class="text-[13px]">Catatan: <?= e($report->technician_note) ?></p>
                    <?php endif; ?>
                </div>
            <?php elseif ($report->status === Report::SELESAI): ?>
                <?php component_open('wave-card', ['tone' => 'green', 'padding' => 'p-lg sm:p-xl', 'class' => 'mx-card']); ?>
                    <div class="flex flex-col gap-sm">
                        <h2 class="section-title text-on-surface">Perbaikan Telah Selesai</h2>
                        <p class="font-label text-label text-on-surface-variant">Ditutup pada <?= e(Format::longDate($report->resolved_at)) ?> pukul <?= e(Format::time($report->resolved_at)) ?>. Laporan ini otomatis terhitung sebagai kontribusi valid pelapor.</p>
                        <a href="<?= e(route('technician.queue')) ?>" class="btn-secondary btn-sm mt-sm self-start">Kembali ke Antrean</a>
                    </div>
                <?php component_close(); ?>
            <?php endif; ?>
        </div>
    </div>

    <?php slot('after'); ?>
        <?= component('camera-dialog', []) ?>
        <?= component('photo-lightbox', []) ?>
    <?php endslot(); ?>
<?php component_close(); ?>
