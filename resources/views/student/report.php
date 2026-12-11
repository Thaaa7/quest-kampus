<?php
    $viaQr = $viaQr ?? false;
    $subtitle = $room ? ($room->code.' · '.$room->name) : 'Pilih gedung dan ruangan yang bermasalah';
    $backUrl = $viaQr && $room
        ? route('room.show', $room->qr_token)
        : ($room ? route('rooms.show', $room) : route('beranda'));
    $backLabel = $room ? 'Kembali ke ruangan' : 'Beranda';
    $formAction = $viaQr && $room
        ? route('report.store', $room->qr_token)
        : route('report.direct.store');
?>
<?php component_open('layouts.mobile', ['title' => 'Buat Laporan Kerusakan', 'heading' => 'Buat Laporan Kerusakan', 'subtitle' => $subtitle, 'back' => $backUrl, 'back-label' => $backLabel, 'nav' => $viaQr ? 'pindai' : 'beranda']); ?>
    <?php if ($room): ?>
        <?php component_open('wave-card', ['tone' => $room->conditionTone(), 'padding' => 'p-lg', 'aria-label' => 'Status kondisi ruangan']); ?>
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <div>
                    <span class="font-code text-[12px] font-bold text-on-surface-variant"><?= e($room->code) ?></span>
                    <p class="font-label text-[15px] font-bold text-on-surface"><?= e($room->name) ?></p>
                    <p class="font-caption text-[12px] text-on-surface-variant"><?= e($room->location()) ?></p>
                </div>
                <span class="pill-muted"><?= e($room->conditionLabel()) ?></span>
            </div>
        <?php component_close(); ?>
    <?php endif; ?>

    <form id="report-form" method="POST" action="<?= e($formAction) ?>" enctype="multipart/form-data" class="flex flex-col gap-xl"
          data-report-form data-validate-report
          data-symptoms='<?= json_attr($symptoms) ?>'
          data-duplicates-by-room='<?= json_attr($duplicatesByRoom ?? []) ?>'
          data-submitting="Mengirim laporan…" novalidate>
        <?= csrf_field() ?>
        <?php $forced = old('force_new', $forced); ?>
        <?php if ($forced): ?>
            <input type="hidden" name="force_new" value="<?= e($forced) ?>">
        <?php endif; ?>
        <?php if ($errors->any()): ?>
            <div class="notice-error" role="alert">Laporan belum terkirim. Periksa bagian yang ditandai merah di bawah.</div>
        <?php endif; ?>
        <div id="report-client-error" hidden class="notice-error flex flex-col gap-xs" role="alert"></div>

        <?php if (! $viaQr): ?>
            <section class="mx-card flex flex-col gap-md p-lg" aria-labelledby="pilih-lokasi-judul">
                <h2 id="pilih-lokasi-judul" class="section-title flex items-center gap-sm">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-container font-label text-[13px] font-bold text-on-primary-container">1</span>
                    <span>Lokasi Gedung &amp; Ruangan</span>
                </h2>
                <div class="grid gap-md sm:grid-cols-2">
                    <div class="flex flex-col gap-xs">
                        <label for="report-building" class="field-label">Gedung</label>
                        <select id="report-building" class="input" data-building-filter>
                            <?php foreach ($buildings as $b): ?>
                                <option value="<?= e($b->id) ?>" <?= ((int) $selectedBuildingId === (int) $b->id) ? 'selected' : '' ?>><?= e($b->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex flex-col gap-xs">
                        <label for="room_id" class="field-label">Ruangan</label>
                        <select id="room_id" name="room_id" required class="<?= cls(['input', 'input-error' => $errors->has('room_id')]) ?>">
                            <option value="">Pilih ruangan...</option>
                            <?php foreach ($buildings as $b): ?>
                                <optgroup label="<?= e($b->name) ?>" data-building-group="<?= e($b->id) ?>">
                                    <?php foreach ($b->rooms as $r): ?>
                                        <option value="<?= e($r->id) ?>" data-building="<?= e($b->id) ?>" <?= ((string) old('room_id', $room?->id) === (string) $r->id) ? 'selected' : '' ?>>
                                            <?= e($r->code) ?> · <?= e($r->name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($errors->has('room_id')): $message = $errors->first('room_id'); ?><p class="field-error" role="alert"><?= e($message) ?></p><?php endif; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <fieldset class="flex flex-col gap-md">
            <legend class="section-title mb-sm flex items-center gap-sm">
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-container font-label text-[13px] font-bold text-on-primary-container"><?= e($viaQr ? 1 : 2) ?></span>
                <span>Pilih Kategori Kerusakan</span>
            </legend>
            <div class="grid grid-cols-2 gap-sm sm:grid-cols-4 sm:gap-md">
                <?php foreach ($categories as $key => $cat): ?>
                    <label class="group relative flex min-h-[64px] items-center gap-sm rounded-2xl border border-outline-variant/70 bg-surface p-sm pr-[30px] shadow-sm transition duration-state-change ease-state-change hover:border-outline sm:min-h-[104px] sm:flex-col sm:items-start sm:justify-between sm:p-md has-[:checked]:border-primary has-[:checked]:bg-primary-container has-[:checked]:text-on-primary-container has-[:checked]:ring-1 has-[:checked]:ring-primary has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-[3px] has-[:focus-visible]:outline-focus">
                        <input type="radio" name="category" value="<?= e($key) ?>" class="sr-only" <?= (old('category', $forced) === $key) ? 'checked' : '' ?>
                               <?php if (isset($duplicates[$key])): ?> data-confirm-url="<?= e($duplicates[$key]) ?>" <?php endif; ?> data-short="<?= e($cat['short']) ?>">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-inset text-on-surface-variant transition-colors group-has-[:checked]:bg-primary group-has-[:checked]:text-on-primary">
                            <?= icon($cat['icon'], false, 'h-5 w-5') ?>
                        </span>
                        <span class="font-label text-[13px] font-medium leading-[18px] sm:text-label"><?= e($cat['label']) ?></span>
                        <span class="absolute right-[8px] top-[8px] hidden text-primary group-has-[:checked]:block"><?= icon('check_circle', (bool) (true), 'h-5 w-5') ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if ($errors->has('category')): $message = $errors->first('category'); ?><p class="field-error" role="alert"><?= e($message) ?></p><?php endif; ?>

            <?php component_open('wave-card', ['tone' => 'amber', 'padding' => 'p-lg', 'id' => 'duplicate-hint', 'hidden' => true, 'role' => 'status']); ?>
                <div class="flex flex-col gap-md">
                    <p class="font-label text-label font-semibold text-on-surface">Kerusakan <span id="duplicate-label">kategori ini</span> di ruangan ini sudah dilaporkan.</p>
                    <p class="font-caption text-caption text-on-surface-variant">Untuk mencegah duplikat tiket, konfirmasi laporan yang sudah ada kecuali objek kerusakannya berbeda.</p>
                    <a id="duplicate-link" href="#" class="btn-secondary btn-sm mt-xs self-start">Lihat &amp; Konfirmasi Laporan</a>
                </div>
            <?php component_close(); ?>
        </fieldset>

        <section class="flex flex-col gap-sm">
            <h2 class="section-title flex items-center gap-sm">
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-container font-label text-[13px] font-bold text-on-primary-container"><?= e($viaQr ? 2 : 3) ?></span>
                <span>Foto Bukti Before</span>
            </h2>
            <?= component('camera-field', ['name' => 'photo', 'label' => 'Foto kerusakan saat ini', 'hint' => 'Format JPG, PNG, atau WEBP maksimal 8 MB.']) ?>
        </section>

        <section class="flex flex-col gap-sm">
            <h2 class="section-title flex items-center gap-sm">
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-container font-label text-[13px] font-bold text-on-primary-container"><?= e($viaQr ? 3 : 4) ?></span>
                <span>Keterangan Singkat</span>
            </h2>
            <div id="symptom-chips-wrap" hidden class="flex flex-col gap-xs">
                <span class="meta">Pilih cepat gejala umum (opsional):</span>
                <div id="symptom-chips" class="flex flex-wrap gap-xs" role="group" aria-label="Gejala umum"></div>
            </div>
            <label for="description" class="field-label">Keterangan kerusakan</label>
            <textarea id="description" name="description" rows="3" maxlength="200" required data-counter="description-count" placeholder="Contoh: Unit AC bagian depan mengeluarkan suara keras dan tidak dingin"
                      class="<?= cls(['input', 'input-error' => $errors->has('description')]) ?>"><?= e(old('description')) ?></textarea>
            <div class="flex justify-between gap-sm">
                <?php if ($errors->has('description')): $message = $errors->first('description'); ?><p class="field-error" role="alert"><?= e($message) ?></p><?php else: ?><span></span><?php endif; ?>
                <span id="description-count" class="meta font-code" aria-live="polite">0/200</span>
            </div>
        </section>
    </form>

    <?php slot('sticky'); ?>
        <div class="pt-sm">
            <button type="submit" form="report-form" class="mx-cta w-full">Kirim Laporan Kerusakan</button>
        </div>
    <?php endslot(); ?>
    <?php slot('after'); ?>
        <?= component('camera-dialog', []) ?>
    <?php endslot(); ?>
<?php component_close(); ?>
