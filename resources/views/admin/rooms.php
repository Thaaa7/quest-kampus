<?php use App\Support\Format; ?>
<?php component_open('layouts.admin', ['title' => 'Ruangan & Cetak QR', 'active' => 'rooms', 'flush-top' => true]); ?>
    <?php slot('hero'); ?>
        <section class="mx-header py-lg" aria-label="Header Ruangan dan QR">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto flex max-w-[1280px] flex-wrap items-center justify-between gap-md px-lg lg:px-xl">
                <div class="min-w-0">
                    <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Ruangan &amp; Pembuatan / Cetak QR</h1>
                    <p class="mt-[2px] font-caption text-[13px] text-white/80">Tambah ruangan, pantau kondisi, reset token QR, dan cetak stiker QR ruangan.</p>
                </div>
                <div class="flex flex-wrap gap-sm">
                    <button type="button" class="btn-brand-ghost btn-sm" data-dialog-open="building-dialog" aria-haspopup="dialog">Tambah Gedung</button>
                    <button type="button" class="btn-on-brand btn-sm" data-dialog-open="room-dialog" aria-haspopup="dialog" <?= (count($buildings) === 0) ? 'disabled' : '' ?>>Tambah Ruangan</button>
                </div>
            </div>
        </section>
    <?php endslot(); ?>

    <?php if (count($buildings) === 0): ?>
        <section class="mx-card px-lg py-3xl text-center">
            <p class="font-title text-title">Belum ada gedung.</p>
            <p class="meta mt-xs">Tambahkan gedung terlebih dahulu, lalu tambahkan ruangan di dalamnya.</p>
        </section>
    <?php else: ?>
        <div class="grid items-start gap-xl lg:grid-cols-[240px_1fr]">
            <nav class="mx-card overflow-hidden" aria-label="Daftar gedung">
                <ul class="flex overflow-x-auto no-scrollbar gap-xs p-sm lg:block lg:divide-y lg:divide-outline-variant lg:p-0">
                    <?php foreach ($buildings as $b): ?>
                        <?php $isActive = $building && $building->id === $b->id; ?>
                        <li class="shrink-0">
                            <a href="<?= e(route('admin.rooms', ['gedung' => $b->id])) ?>" class="<?= cls(['flex min-h-[42px] items-center justify-between gap-sm rounded-lg px-md py-xs font-label text-label whitespace-nowrap transition-colors duration-state-change ease-state-change lg:min-h-[46px] lg:rounded-none lg:px-lg lg:py-md', 'bg-primary-container font-semibold text-on-primary-container lg:border-l-[3px] lg:border-l-primary lg:bg-primary-container/50 lg:text-primary' => $isActive, 'bg-surface-inset text-on-surface-variant hover:bg-surface-hover hover:text-on-surface lg:bg-transparent' => ! $isActive]) ?>" <?php if ($isActive): ?> aria-current="page" <?php endif; ?>>
                                <span><?= e($b->name) ?></span>
                                <span class="font-code text-code-sm opacity-80"><?= e($b->rooms_count) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="flex min-w-0 flex-col gap-lg">
                <form method="GET" action="<?= e(route('admin.rooms')) ?>" class="flex flex-wrap items-center gap-sm">
                    <input type="hidden" name="gedung" value="<?= e($building->id) ?>">
                    <div class="relative min-w-[200px] flex-1 sm:max-w-[340px]">
                        <label for="room-search" class="sr-only">Cari ruangan</label>
                        <?= icon('search', false, 'pointer-events-none absolute left-md top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant') ?>
                        <input id="room-search" name="q" type="search" value="<?= e($search) ?>" placeholder="Cari kode atau nama ruangan..." class="input py-sm pl-[42px] font-label text-label">
                    </div>
                    <button type="submit" class="btn-secondary btn-sm">Cari</button>
                    <?php if ($search !== ''): ?>
                        <a href="<?= e(route('admin.rooms', ['gedung' => $building->id])) ?>" class="btn-ghost btn-sm">Reset</a>
                    <?php endif; ?>
                </form>

                <form method="POST" action="<?= e(route('admin.rooms.print')) ?>" class="flex min-w-0 flex-col gap-md" target="_blank" data-require-checked>
                    <?= csrf_field() ?>
                    <?php if (count($rooms) > 0): ?>
                        <label class="flex min-h-[44px] items-center gap-sm self-start rounded-lg border border-outline-variant bg-surface px-md py-xs font-label text-label lg:hidden">
                            <input type="checkbox" data-check-all class="h-5 w-5 rounded-sm border-outline text-primary focus:ring-primary">
                            Pilih semua ruangan (<?= e(count($rooms)) ?>)
                        </label>
                    <?php endif; ?>
                    <section class="lg:mx-card lg:overflow-x-auto" aria-label="Ruangan <?= e($building->name) ?>">
                        <?php if (count($rooms) === 0): ?>
                            <?php if ($search !== ''): ?>
                                <div class="panel flex flex-col items-center gap-sm px-lg py-2xl text-center">
                                    <p class="meta">Tidak ada ruangan yang cocok dengan "<?= e($search) ?>" di <?= e($building->name) ?>.</p>
                                    <a href="<?= e(route('admin.rooms', ['gedung' => $building->id])) ?>" class="btn-secondary btn-sm">Tampilkan semua ruangan</a>
                                </div>
                            <?php else: ?>
                                <p class="panel px-lg py-2xl text-center meta"><?= e($building->name) ?> belum punya ruangan. Tekan Tambah Ruangan.</p>
                            <?php endif; ?>
                        <?php else: ?>
                            <table class="table-stack w-full border-collapse lg:min-w-[660px]">
                                <thead>
                                    <tr class="border-b border-outline-variant">
                                        <th class="th pl-lg" scope="col">
                                            <input type="checkbox" data-check-all aria-label="Pilih semua ruangan di <?= e($building->name) ?>" title="Pilih semua ruangan" class="h-5 w-5 rounded-sm border-outline text-primary focus:ring-primary">
                                        </th>
                                        <th class="th" scope="col">Kode</th>
                                        <th class="th" scope="col">Nama Ruangan</th>
                                        <th class="th" scope="col">Lantai</th>
                                        <th class="th" scope="col">Kondisi</th>
                                        <th class="th" scope="col">Laporan Aktif</th>
                                        <th class="th" scope="col">Stiker QR</th>
                                        <th class="th pr-lg text-right" scope="col">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-outline-variant">
                                    <?php foreach ($rooms as $room): ?>
                                        <?php $isHighlighted = $preview && $preview->id === $room->id && array_key_exists('ruang', $_GET); ?>
                                        <?php $condStamp = match ($room->conditionStatus()) { 'mendesak' => 'mendesak', 'aktif' => 'ada_laporan', default => 'normal' }; ?>
                                        <tr class="<?= cls(['hover:bg-surface-hover', 'bg-primary-container/60' => $isHighlighted]) ?>">
                                            <td class="td lg:pl-lg" data-label="Pilih untuk dicetak">
                                                <input type="checkbox" name="rooms[]" value="<?= e($room->id) ?>" data-check-item aria-label="Pilih <?= e($room->code) ?>" class="h-5 w-5 rounded-sm border-outline text-primary focus:ring-primary">
                                            </td>
                                            <td class="td" data-label="Kode">
                                                <button type="button" data-sticker-open="<?= e($room->id) ?>" data-sticker-code="<?= e($room->code) ?>" class="whitespace-nowrap font-code text-code-sm font-semibold text-primary underline decoration-1 underline-offset-4 hover:text-primary-hover">
                                                    <?= e($room->code) ?>
                                                </button>
                                            </td>
                                            <td class="td font-label text-label lg:min-w-[160px]" data-label="Nama"><?= e($room->name) ?></td>
                                            <td class="td meta" data-label="Lantai"><?= e($room->floor ?? '-') ?></td>
                                            <td class="td" data-label="Kondisi">
                                                <?= component('stamp', ['status' => $condStamp]) ?>
                                            </td>
                                            <td class="td font-code text-code-sm" data-label="Laporan Aktif"><?= e(count($room->openReports)) ?></td>
                                            <td class="td" data-label="Stiker QR">
                                                <?php if ($room->qr_printed_at): ?>
                                                    <span class="meta">Dicetak <?= e(Format::date($room->qr_printed_at)) ?></span>
                                                <?php else: ?>
                                                    <?= component('stamp', ['status' => 'unprinted']) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="td lg:pr-lg lg:text-right" data-label="Aksi">
                                                <div class="inline-flex items-center gap-xs">
                                                    <button type="button" class="btn-icon" data-sticker-open="<?= e($room->id) ?>" data-sticker-code="<?= e($room->code) ?>" aria-label="Pratinjau stiker QR <?= e($room->code) ?>" title="Pratinjau stiker QR"><?= icon('qr_code_2', false, 'h-5 w-5') ?></button>
                                                    <a href="<?= e(route('admin.rooms.edit', $room)) ?>" class="btn-icon" aria-label="Ubah ruangan <?= e($room->code) ?>" title="Ubah ruangan"><?= icon('edit', false, 'h-5 w-5') ?></a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </section>
                    <?php if ($errors->has('rooms')): $message = $errors->first('rooms'); ?><p class="field-error" role="alert"><?= e($message) ?></p><?php endif; ?>
                    <?php if (count($rooms) > 0): ?>
                        <div class="flex flex-wrap items-center justify-between gap-md pt-xs">
                            <p class="meta">Centang ruangan, lalu cetak stiker QR-nya. Klik kode ruangan untuk pratinjau QR.</p>
                            <button type="submit" class="mx-cta btn-sm w-full sm:w-auto"><?= icon('print', false, 'h-5 w-5') ?> Cetak Stiker QR <span data-checked-count></span></button>
                        </div>
                    <?php endif; ?>
                </form>

                <?php foreach ($rooms as $room): ?>
                    <template id="sticker-tpl-<?= e($room->id) ?>">
                        <?= view('admin.partials.sticker', ['room' => $room, 'qr' => $roomQrs[$room->id]] + get_defined_vars()) ?>
                    </template>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php slot('after'); ?>
        <dialog id="sticker-modal" class="dialog" aria-labelledby="sticker-modal-title">
            <div class="flex flex-col gap-lg p-xl">
                <div class="flex items-start justify-between gap-md">
                    <h2 id="sticker-modal-title" class="section-title">Pratinjau Stiker QR</h2>
                    <button type="button" class="btn-icon -mr-sm -mt-sm" data-dialog-close aria-label="Tutup"><?= icon('close') ?></button>
                </div>
                <div id="sticker-modal-body"></div>
                <div class="flex flex-col gap-xs">
                    <p class="meta">Ukuran asli 8 x 8 cm, siap cetak di kertas A4 melalui tabel ruangan.</p>
                    <p class="meta">Bila stiker rusak atau disalahgunakan, buka halaman ubah ruangan dan centang Buat Ulang QR.</p>
                </div>
                <button type="button" class="btn-secondary btn-sm self-end" data-dialog-close>Tutup</button>
            </div>
        </dialog>

        <dialog id="room-dialog" class="dialog" aria-labelledby="room-title" <?php if ($errors->room->any()): ?> data-open-on-load <?php endif; ?>>
            <form method="POST" action="<?= e(route('admin.rooms.store')) ?>" class="flex flex-col gap-lg p-xl">
                <?= csrf_field() ?>
                <div class="flex items-start justify-between gap-md">
                    <h2 id="room-title" class="section-title">Tambah Ruangan Baru</h2>
                    <button type="button" class="btn-icon -mr-sm -mt-sm" data-dialog-close aria-label="Tutup"><?= icon('close') ?></button>
                </div>
                <?= view('admin.partials.room-fields', ['bag' => $errors->room, 'room' => null, 'selectedBuilding' => old('building_id', $building?->id)] + get_defined_vars()) ?>
                <div class="flex justify-end gap-sm">
                    <button type="button" class="btn-secondary btn-sm" data-dialog-close>Batal</button>
                    <button type="submit" class="btn-primary btn-sm">Simpan Ruangan</button>
                </div>
            </form>
        </dialog>

        <dialog id="building-dialog" class="dialog" aria-labelledby="building-title" <?php if ($errors->building->any()): ?> data-open-on-load <?php endif; ?>>
            <form method="POST" action="<?= e(route('admin.buildings.store')) ?>" class="flex flex-col gap-lg p-xl">
                <?= csrf_field() ?>
                <input type="hidden" name="from" value="rooms">
                <div class="flex items-start justify-between gap-md">
                    <h2 id="building-title" class="section-title">Tambah Gedung Baru</h2>
                    <button type="button" class="btn-icon -mr-sm -mt-sm" data-dialog-close aria-label="Tutup"><?= icon('close') ?></button>
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="building_code" class="field-label">Kode gedung</label>
                    <input id="building_code" name="code" value="<?= e($errors->building->any() ? old('code') : '') ?>" maxlength="10" required placeholder="Contoh: D" class="<?= cls(['input font-code uppercase', 'input-error' => $errors->building->has('code')]) ?>">
                    <?php if ($errors->building->has('code')): ?><p class="field-error"><?= e($errors->building->first('code')) ?></p><?php endif; ?>
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="building_name" class="field-label">Nama gedung</label>
                    <input id="building_name" name="name" value="<?= e($errors->building->any() ? old('name') : '') ?>" maxlength="100" required placeholder="Contoh: Gedung D" class="<?= cls(['input', 'input-error' => $errors->building->has('name')]) ?>">
                    <?php if ($errors->building->has('name')): ?><p class="field-error"><?= e($errors->building->first('name')) ?></p><?php endif; ?>
                </div>
                <div class="flex justify-end gap-sm">
                    <button type="button" class="btn-secondary btn-sm" data-dialog-close>Batal</button>
                    <button type="submit" class="btn-primary btn-sm">Simpan Gedung</button>
                </div>
            </form>
        </dialog>
    <?php endslot(); ?>
<?php component_close(); ?>
