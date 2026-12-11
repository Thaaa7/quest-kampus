<?php
    use App\Support\Format;

    $floorParam = $selectedFloor === null ? 'none' : $selectedFloor;
    $floorText = $selectedFloor === null ? 'Semua / Non-Lantai' : 'Lantai '.$selectedFloor;
    $isEdit = $mode === 'edit';
    $gedungParam = $allBuildings ? 'semua' : $building?->id;
    $scopeTitle = $allBuildings ? 'Semua Gedung FTK' : ($building?->name ?? 'Kampus');

    $roomPayload = function (\App\Models\Room $r) use ($gedungParam, $floorParam): array {
        return [
            'id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'location' => $r->location(),
            'pinTone' => $r->qrPinTone(),
            'pinLabel' => $r->qrPinLabel(),
            'printedText' => $r->qr_printed_at ? 'Dicetak '.Format::date($r->qr_printed_at) : 'Belum pernah dicetak',
            'hasPin' => $r->hasPin(),
            'x' => $r->qr_pin_x,
            'y' => $r->qr_pin_y,
            'locationNote' => $r->qr_location_note ?? '',
            'conditionLabel' => $r->conditionLabel(),
            'openCount' => count($r->openReports),
            'saveUrl' => route('admin.floorplans.pin.save', $r),
            'clearUrl' => route('admin.floorplans.pin.clear', $r),
            'resetUrl' => route('admin.floorplans.reset-token', $r),
            'editUrl' => route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $r->id, 'mode' => 'edit']),
        ];
    };
?>
<?php component_open('layouts.admin', ['title' => 'Denah Penempatan QR', 'active' => 'floorplans', 'flush-top' => true]); ?>
    <?php slot('hero'); ?>
        <section class="mx-header py-lg sm:py-xl" aria-label="Header Denah QR Admin">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto flex max-w-[1280px] flex-wrap items-start justify-between gap-md px-lg lg:px-xl">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-sm">
                        <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Denah Penempatan QR Ruangan</h1>
                        <span class="rounded-full bg-white/15 px-md py-[2px] font-label text-[11px] font-semibold text-white">Khusus Admin</span>
                    </div>
                    <p class="mt-xs font-caption text-[13px] text-white/80">Pantau posisi fisik stiker QR per gedung dan lantai. Hanya tersedia untuk peran Admin.</p>
                </div>
                <?php if (count($buildings) > 0): ?>
                    <div class="flex flex-wrap items-center gap-sm">
                        <a href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $selected?->id, 'mode' => 'edit'])) ?>#upload-denah"
                           class="btn-brand-ghost btn-sm">
                            <?= icon('photo_camera', false, 'h-4 w-4') ?> Unggah Denah Lantai
                        </a>
                        <?php if ($isEdit): ?>
                            <a href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $selected?->id])) ?>"
                               data-fp-preserve-scroll
                               class="btn-brand-ghost btn-sm">Selesai Edit</a>
                        <?php else: ?>
                            <a href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $selected?->id, 'mode' => 'edit'])) ?>"
                               data-fp-preserve-scroll
                               class="btn-on-brand btn-sm">
                                <?= icon('edit', false, 'h-4 w-4') ?> Mode Edit Pin
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endslot(); ?>

    
    <div class="grid grid-cols-2 gap-sm sm:gap-md xl:grid-cols-4">
        <?= component('kpi-wave-card', ['tone' => 'blue', 'icon' => 'meeting_room', 'badge' => $kpi['total_buildings'].' Gedung', 'label' => 'Total Ruangan', 'value' => $kpi['total_rooms'], 'unit' => 'ruangan']) ?>
        <?= component('kpi-wave-card', ['tone' => 'green', 'icon' => 'qr_code_2', 'badge' => $kpi['installed_pct'].'% Tercetak', 'label' => 'QR Terpasang', 'value' => $kpi['installed'], 'unit' => 'ruangan']) ?>
        <?= component('kpi-wave-card', ['tone' => 'amber', 'icon' => 'print', 'badge' => 'Perlu Cetak', 'label' => 'Belum Dicetak / Reset', 'value' => $kpi['unprinted'] + $kpi['reset_needed'], 'unit' => 'ruangan']) ?>
        <?= component('kpi-wave-card', ['tone' => 'red', 'icon' => 'qr_code_scanner', 'badge' => count($unpinnedRooms).' di lantai ini', 'label' => 'Belum Dipetakan', 'value' => $kpi['unpinned'], 'unit' => 'ruangan']) ?>
    </div>

    <?php if (count($buildings) === 0): ?>
        <section class="mx-card px-lg py-3xl text-center">
            <p class="font-title text-title">Belum ada gedung terdaftar.</p>
            <p class="meta mt-xs">Tambahkan gedung dan ruangan terlebih dahulu di menu Gedung / Ruangan.</p>
        </section>
    <?php else: ?>
        
        <section class="mx-card flex flex-col gap-md p-md sm:p-lg" aria-label="Filter gedung dan lantai denah">
            <div class="flex flex-wrap items-center justify-between gap-md">
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih gedung">
                    <a href="<?= e(route('admin.floorplans.index', ['gedung' => 'semua', 'lantai' => $floorParam, 'mode' => $mode])) ?>"
                       data-fp-preserve-scroll
                       class="<?= cls(['mx-pill', 'mx-pill-active' => $allBuildings]) ?>">Semua Gedung (FTK)</a>
                    <?php foreach ($buildings as $b): ?>
                        <a href="<?= e(route('admin.floorplans.index', ['gedung' => $b->id, 'mode' => $mode])) ?>"
                           data-fp-preserve-scroll
                           class="<?= cls(['mx-pill', 'mx-pill-active' => ! $allBuildings && $building?->id === $b->id]) ?>"><?= e($b->name) ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih lantai">
                    <?php foreach ($floors as $fl): ?>
                        <?php $fKey = $fl === null ? 'none' : $fl; ?>
                        <a href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $fKey, 'mode' => $mode])) ?>"
                           data-fp-preserve-scroll
                           class="<?= cls(['mx-pill font-code text-[12px]', 'mx-pill-active' => $selectedFloor === $fl]) ?>">
                            <?= e($fl === null ? 'Non-Lantai' : 'Lt. '.$fl) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex flex-col gap-md border-t border-outline-variant pt-md sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                <form method="GET" action="<?= e(route('admin.floorplans.index')) ?>" data-fp-preserve-scroll class="flex flex-col gap-sm sm:flex-row sm:flex-wrap sm:items-center">
                    <input type="hidden" name="gedung" value="<?= e($gedungParam) ?>">
                    <input type="hidden" name="lantai" value="<?= e($floorParam) ?>">
                    <input type="hidden" name="mode" value="<?= e($mode) ?>">
                    <div class="relative w-full sm:w-[260px]">
                        <label for="denah-search" class="sr-only">Cari ruangan di denah</label>
                        <?= icon('search', false, 'pointer-events-none absolute left-md top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant') ?>
                        <input id="denah-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari kode ruangan atau lokasi tempel..." class="input py-[8px] pl-[36px] text-[13px]">
                    </div>
                    <select name="status" aria-label="Filter status QR" class="input w-full sm:w-[175px] py-[8px] text-[13px]">
                        <option value="">Semua Status QR</option>
                        <option value="terpasang" <?= ($statusFilter === 'terpasang') ? 'selected' : '' ?>>QR Terpasang</option>
                        <option value="belum_cetak" <?= ($statusFilter === 'belum_cetak') ? 'selected' : '' ?>>Belum Dicetak</option>
                        <option value="reset" <?= ($statusFilter === 'reset') ? 'selected' : '' ?>>Perlu Cetak Ulang</option>
                        <option value="belum_dipin" <?= ($statusFilter === 'belum_dipin') ? 'selected' : '' ?>>Belum Dipetakan</option>
                    </select>
                    <div class="flex items-center gap-sm">
                        <button type="submit" class="btn-secondary btn-sm flex-1 sm:flex-none">Terapkan</button>
                        <?php if ($search !== '' || $statusFilter !== ''): ?>
                            <a href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'mode' => $mode])) ?>" data-fp-preserve-scroll class="btn-ghost btn-sm">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="flex flex-wrap items-center gap-md font-caption text-[12px] text-on-surface-variant">
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-success"></span> QR Terpasang</span>
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-secondary-fill"></span> Belum Dicetak</span>
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-accent"></span> Reset / Cetak Ulang</span>
                </div>
            </div>
        </section>

        <?php if ($isEdit): ?>
            <?php component_open('wave-card', ['tone' => 'blue', 'padding' => 'p-lg']); ?>
                <div class="flex flex-wrap items-center justify-between gap-md">
                    <div>
                        <p class="font-label text-[15px] font-bold text-on-surface">
                            Mode Edit Pin Aktif · <?= e($scopeTitle) ?> · <?= e($floorText) ?>
                        </p>
                        <p class="font-caption text-[13px] text-on-surface-variant">
                            Pilih ruangan di panel kanan lalu klik titik posisi stiker QR di atas kanvas denah untuk mengisi koordinat X/Y secara otomatis.
                        </p>
                    </div>
                    <a href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $selected?->id])) ?>"
                       data-fp-preserve-scroll
                       class="btn-secondary btn-sm">Batal &amp; Kembali</a>
                </div>
            <?php component_close(); ?>
        <?php endif; ?>

        
        <div class="grid items-start gap-lg xl:grid-cols-[1fr_380px]">
            
            <section class="<?= cls(['mx-card flex min-w-0 flex-col gap-md p-lg overflow-hidden', 'border-primary border-dashed border-2' => $isEdit]) ?>" aria-label="Kanvas denah penempatan QR">
                <div class="flex flex-wrap items-center justify-between gap-sm">
                    <div class="flex flex-wrap items-center gap-sm">
                        <h2 class="section-title"><?= e($floorPlan?->label ?: 'Denah '.$scopeTitle.' · '.$floorText) ?></h2>
                        <span class="floating-pill text-[11px]"><?= e(count($pinnedRooms)) ?>/<?= e(count($rooms)) ?> dipetakan</span>
                    </div>
                    <div class="flex items-center gap-xs">
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="out" aria-label="Perkecil denah">-</button>
                        <span class="font-code text-[12px] text-on-surface-variant px-xs" data-map-zoom-label>100%</span>
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="in" aria-label="Perbesar denah">+</button>
                    </div>
                </div>

                <div class="overflow-auto rounded-xl border border-outline-variant bg-surface-inset">
                    <div data-floorplan-canvas
                         data-edit-mode="<?= e($isEdit ? 'true' : 'false') ?>"
                         class="<?= cls(['relative w-full origin-top-left transition-transform', 'min-h-[320px] sm:min-h-[460px]' => ! $imageUrl, 'cursor-crosshair' => $isEdit]) ?>">
                        <?php if ($imageUrl): ?>
                            <img src="<?= e($imageUrl) ?>"
                                 alt="Denah <?= e($scopeTitle) ?> <?= e($floorText) ?>"
                                 class="block h-auto w-full select-none pointer-events-none">
                        <?php else: ?>
                            
                            <div class="flex min-h-[320px] sm:min-h-[460px] flex-col justify-between gap-md p-lg select-none pointer-events-none">
                                <div class="grid gap-md sm:grid-cols-2 lg:grid-cols-3">
                                    <?php foreach (array_filter($rooms, fn ($i) => $i % 2 === 0, ARRAY_FILTER_USE_KEY) as $rm): ?>
                                        <?php
                                            $bColor = match ($rm->qrPinStatus()) {
                                                'reset' => 'border-accent/50',
                                                'terpasang' => 'border-success/50',
                                                default => 'border-secondary-fill/50',
                                            };
                                        ?>
                                        <div class="<?= cls(['rounded-xl border bg-surface p-md min-h-[140px]', $bColor, 'ring-2 ring-primary/40' => $selected?->id === $rm->id]) ?>">
                                            <span class="font-code text-[12px] font-bold text-primary"><?= e($rm->code) ?></span>
                                            <p class="font-label text-[13px] font-semibold text-on-surface mt-xs"><?= e($rm->name) ?></p>
                                            <?php if ($rm->qr_location_note): ?>
                                                <p class="meta text-[11px] mt-xs"><?= e($rm->qr_location_note) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="flex h-12 items-center justify-center rounded-lg border border-outline-variant bg-surface-muted font-code text-[11px] font-bold tracking-wider text-on-surface-variant">
                                    KORIDOR UTAMA · <?= e(strtoupper($scopeTitle)) ?> (<?= e(strtoupper($floorText)) ?>)
                                </div>

                                <div class="grid gap-md sm:grid-cols-2 lg:grid-cols-3">
                                    <?php foreach (array_filter($rooms, fn ($i) => $i % 2 === 1, ARRAY_FILTER_USE_KEY) as $rm): ?>
                                        <?php
                                            $bColor = match ($rm->qrPinStatus()) {
                                                'reset' => 'border-accent/50',
                                                'terpasang' => 'border-success/50',
                                                default => 'border-secondary-fill/50',
                                            };
                                        ?>
                                        <div class="<?= cls(['rounded-xl border bg-surface p-md min-h-[140px]', $bColor, 'ring-2 ring-primary/40' => $selected?->id === $rm->id]) ?>">
                                            <span class="font-code text-[12px] font-bold text-primary"><?= e($rm->code) ?></span>
                                            <p class="font-label text-[13px] font-semibold text-on-surface mt-xs"><?= e($rm->name) ?></p>
                                            <?php if ($rm->qr_location_note): ?>
                                                <p class="meta text-[11px] mt-xs"><?= e($rm->qr_location_note) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        
                        <?php foreach ($pinnedRooms as $pinRoom): ?>
                            <?php
                                $isSelectedPin = $selected && $selected->id === $pinRoom->id;
                                $ringClass = $isSelectedPin
                                    ? 'ring-4 ring-primary/35 scale-110 z-20'
                                    : 'z-10 hover:scale-110 hover:z-30';
                            ?>
                            <a href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $pinRoom->id, 'mode' => $mode])) ?>"
                               data-fp-select="<?= e($pinRoom->id) ?>"
                               data-fp-room='<?= json_attr($roomPayload($pinRoom)) ?>'
                               data-pin-id="<?= e($pinRoom->id) ?>"
                               data-pin-idle-border="border-transparent"
                               <?php if ($isSelectedPin && $isEdit): ?> data-active-pin <?php endif; ?>
                               style="left: <?= e($pinRoom->qr_pin_x) ?>%; top: <?= e($pinRoom->qr_pin_y) ?>%;"
                               title="<?= e($pinRoom->name) ?> (<?= e($pinRoom->code) ?> · <?= e($pinRoom->qrPinLabel()) ?>)"
                               class="<?= cls(['group absolute -translate-x-1/2 -translate-y-full inline-flex items-center justify-center rounded-full border border-transparent transition-transform focus:outline-none', $ringClass]) ?>">
                                
                                <svg class="h-7 w-7 drop-shadow-[0_2px_3px_rgba(0,0,0,0.35)]" viewBox="0 0 24 32" fill="none" aria-hidden="true">
                                    <path d="M12 0.75C5.925 0.75 1 5.675 1 11.75C1 19.65 12 31 12 31C12 31 23 19.65 23 11.75C23 5.675 18.075 0.75 12 0.75Z" fill="#EA4335" stroke="#991B1B" stroke-width="1.2"/>
                                    <circle cx="12" cy="11.5" r="4.2" fill="#FFFFFF"/>
                                </svg>

                                
                                <span class="pointer-events-none absolute bottom-full left-1/2 mb-1 -translate-x-1/2 whitespace-nowrap rounded-md bg-slate-900/95 px-2 py-0.5 font-label text-[11px] font-semibold text-white opacity-0 shadow-md transition-opacity group-hover:opacity-100">
                                    <?= e($pinRoom->name) ?>
                                </span>
                            </a>
                        <?php endforeach; ?>

                        <?php if ($isEdit): ?>
                            <?php $showNewPin = $selected && ! $selected->hasPin(); ?>
                            <div data-fp-new-pin
                                 <?php if (! $showNewPin): ?> hidden <?php endif; ?>
                                 style="left: 50%; top: 50%;"
                                 class="pointer-events-none absolute -translate-x-1/2 -translate-y-full z-30 inline-flex flex-col items-center">
                                <span class="mb-0.5 whitespace-nowrap rounded-md bg-red-700 px-2 py-0.5 font-label text-[10px] font-bold text-white shadow" data-fp-new-pin-label>PIN BARU: <?= e($selected?->name ?? '') ?></span>
                                <svg class="h-7 w-7 animate-bounce drop-shadow-[0_3px_4px_rgba(0,0,0,0.4)]" viewBox="0 0 24 32" fill="none" aria-hidden="true">
                                    <path d="M12 0.75C5.925 0.75 1 5.675 1 11.75C1 19.65 12 31 12 31C12 31 23 19.65 23 11.75C23 5.675 18.075 0.75 12 0.75Z" fill="#EA4335" stroke="#FFFFFF" stroke-width="1.5"/>
                                    <circle cx="12" cy="11.5" r="4.2" fill="#FFFFFF"/>
                                </svg>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            
            <aside class="flex min-w-0 flex-col gap-md">
                <?php if (! $isEdit): ?>
                    <?php if ($selected): ?>
                        <?php foreach ($rooms as $qrRoom): ?>
                            <template id="fp-qr-<?= e($qrRoom->id) ?>"><?= $roomQrs[$qrRoom->id] ?></template>
                        <?php endforeach; ?>

                        <section data-fp-inspector class="mx-card flex flex-col gap-md p-lg" aria-label="Detail titik QR ruangan terpilih">
                            <?php component_open('wave-card', ['tone' => $selected->qrPinTone(), 'padding' => 'p-md', 'data-fp-wave' => true]); ?>
                                <div class="flex items-start justify-between gap-sm">
                                    <div>
                                        <span data-fp-code class="font-code text-[12px] font-bold text-on-surface-variant"><?= e($selected->code) ?></span>
                                        <h2 data-fp-name class="font-headline text-[18px] font-bold text-on-surface"><?= e($selected->name) ?></h2>
                                        <p data-fp-location class="font-caption text-[12px] text-on-surface-variant"><?= e($selected->location()) ?></p>
                                    </div>
                                    <span data-fp-pin-label class="pill-muted text-[11px]"><?= e($selected->qrPinLabel()) ?></span>
                                </div>
                            <?php component_close(); ?>

                            <div class="panel flex items-center gap-md p-md">
                                <div data-fp-qr class="h-20 w-20 shrink-0 rounded-lg border border-outline bg-white p-1.5 [&>svg]:h-full [&>svg]:w-full">
                                    <?= $selectedQr ?>
                                </div>
                                <div class="min-w-0 flex flex-col gap-[3px]">
                                    <span class="font-label text-[13px] font-bold text-on-surface">Pratinjau Stiker QR</span>
                                    <span data-fp-printed class="meta">
                                        <?= e($selected->qr_printed_at ? 'Dicetak '.Format::date($selected->qr_printed_at) : 'Belum pernah dicetak') ?>
                                    </span>
                                    <span data-fp-pin-text class="font-code text-[12px] text-primary">
                                        <?= e($selected->hasPin() ? 'Pin: X '.number_format($selected->qr_pin_x, 1).'% · Y '.number_format($selected->qr_pin_y, 1).'%' : 'Pin belum ditempatkan') ?>
                                    </span>
                                </div>
                            </div>

                            <dl class="divide-y divide-outline-variant text-[13px]">
                                <div class="flex items-center justify-between gap-sm py-sm">
                                    <dt class="meta">Lokasi Tempel</dt>
                                    <dd data-fp-location-note class="font-medium text-on-surface text-right"><?= e($selected->qr_location_note ?: 'Belum diisi') ?></dd>
                                </div>
                                <div class="flex items-center justify-between gap-sm py-sm">
                                    <dt class="meta">Kondisi Ruangan</dt>
                                    <dd data-fp-condition class="font-semibold text-on-surface"><?= e($selected->conditionLabel()) ?> (<?= e(count($selected->openReports)) ?>)</dd>
                                </div>
                            </dl>

                            <form method="POST" action="<?= e(route('admin.rooms.print')) ?>" target="_blank" class="mt-xs">
                                <?= csrf_field() ?>
                                <input data-fp-print-room type="hidden" name="rooms[]" value="<?= e($selected->id) ?>">
                                <button type="submit" class="mx-cta w-full btn-sm">
                                    <?= icon('print', false, 'h-4 w-4') ?> Cetak Stiker QR Ruangan
                                </button>
                            </form>

                            <div class="grid grid-cols-2 gap-sm">
                                <a data-fp-edit-link
                                   data-fp-preserve-scroll
                                   href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $selected->id, 'mode' => 'edit'])) ?>"
                                   class="btn-secondary btn-sm">Pindahkan Pin</a>
                                <form data-fp-reset-form data-fp-preserve-scroll method="POST" action="<?= e(route('admin.floorplans.reset-token', $selected)) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="scope" value="<?= e($gedungParam) ?>">
                                    <button type="submit" class="btn-danger-outline btn-sm w-full">Reset Token QR</button>
                                </form>
                            </div>
                        </section>
                    <?php endif; ?>

                    <?php if (count($unpinnedRooms) > 0): ?>
                        <?php component_open('wave-card', ['tone' => 'red', 'padding' => 'p-lg']); ?>
                            <div class="flex flex-col gap-sm">
                                <div class="flex items-center justify-between gap-sm">
                                    <h3 class="font-label text-[14px] font-bold text-on-surface">Belum Dipetakan di <?= e($floorText) ?></h3>
                                    <span class="floating-pill font-code text-[11px]"><?= e(count($unpinnedRooms)) ?></span>
                                </div>
                                <div class="flex flex-col gap-xs">
                                    <?php foreach ($unpinnedRooms as $uRoom): ?>
                                        <a href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $uRoom->id, 'mode' => 'edit'])) ?>"
                                           data-fp-preserve-scroll
                                           class="flex items-center justify-between rounded-xl border border-outline-variant bg-surface px-md py-sm text-[12px] hover:border-primary">
                                            <span class="font-code font-semibold text-on-surface"><?= e($uRoom->code) ?> · <?= e($uRoom->name) ?></span>
                                            <span class="font-label font-bold text-primary shrink-0">Taruh Pin</span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php component_close(); ?>
                    <?php endif; ?>
                <?php else: ?>
                    
                    <section data-fp-editor class="mx-card flex flex-col gap-md p-lg" aria-label="Penempatan pin ruangan">
                        <h2 class="section-title">Penempatan Pin (<?= e(count($rooms)) ?> Ruangan)</h2>

                        <div class="flex max-h-[210px] flex-col gap-xs overflow-y-auto pr-xs">
                            <?php foreach ($rooms as $rItem): ?>
                                <?php $activeItem = $selected && $selected->id === $rItem->id; ?>
                                <a href="<?= e(route('admin.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $rItem->id, 'mode' => 'edit'])) ?>"
                                   data-fp-select="<?= e($rItem->id) ?>"
                                   data-fp-room='<?= json_attr($roomPayload($rItem)) ?>'
                                   data-list-room-id="<?= e($rItem->id) ?>"
                                   class="<?= cls(['flex items-center justify-between gap-sm rounded-xl border px-md py-sm text-[12px]', 'border-primary bg-primary-container text-on-primary-container' => $activeItem, 'border-outline-variant bg-surface-inset text-on-surface hover:border-outline' => ! $activeItem]) ?>">
                                    <div class="min-w-0">
                                        <span class="block font-code font-bold"><?= e($rItem->code) ?></span>
                                        <span class="block truncate text-[11px] opacity-80"><?= e($rItem->name) ?></span>
                                    </div>
                                    <span class="font-code text-[11px] shrink-0">
                                        <?= e($rItem->hasPin() ? 'X '.round($rItem->qr_pin_x).'% Y '.round($rItem->qr_pin_y).'%' : 'Belum dipin') ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($selected): ?>
                            <form data-fp-save-form data-fp-preserve-scroll method="POST" action="<?= e(route('admin.floorplans.pin.save', $selected)) ?>" class="flex flex-col gap-sm border-t border-outline-variant pt-md" data-submitting="Menyimpan pin…">
                                <?= csrf_field() ?>
                                <input type="hidden" name="scope" value="<?= e($gedungParam) ?>">
                                <input type="hidden" name="stay_edit" value="1">
                                <div class="flex items-center justify-between gap-sm">
                                    <span data-fp-target-code class="font-label text-[13px] font-bold text-on-surface">Target: <?= e($selected->code) ?></span>
                                    <span class="font-code text-[12px] text-primary" data-pin-coords>
                                        X: <?= e(number_format($selected->qr_pin_x ?? 50, 1)) ?>% · Y: <?= e(number_format($selected->qr_pin_y ?? 50, 1)) ?>%
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-sm">
                                    <div class="flex flex-col gap-xs">
                                        <label for="qr_pin_x" class="field-label text-[12px]">Koordinat X (%)</label>
                                        <input id="qr_pin_x" name="qr_pin_x" type="number" step="0.1" min="0" max="100"
                                               value="<?= e(old('qr_pin_x', $selected->qr_pin_x ?? 50)) ?>" required class="input font-code py-xs text-[13px]">
                                    </div>
                                    <div class="flex flex-col gap-xs">
                                        <label for="qr_pin_y" class="field-label text-[12px]">Koordinat Y (%)</label>
                                        <input id="qr_pin_y" name="qr_pin_y" type="number" step="0.1" min="0" max="100"
                                               value="<?= e(old('qr_pin_y', $selected->qr_pin_y ?? 50)) ?>" required class="input font-code py-xs text-[13px]">
                                    </div>
                                </div>
                                <div class="flex flex-col gap-xs">
                                    <label for="qr_location_note" class="field-label text-[12px]">Catatan Posisi Fisik Stiker</label>
                                    <input id="qr_location_note" name="qr_location_note" maxlength="150"
                                           value="<?= e(old('qr_location_note', $selected->qr_location_note)) ?>"
                                           placeholder="Contoh: Kusen pintu kiri, dekat saklar" class="input py-xs text-[13px]">
                                </div>
                                <button type="submit" class="mx-cta btn-sm mt-sm w-full">Simpan Posisi Pin</button>
                            </form>

                            <form data-fp-clear-form data-fp-preserve-scroll method="POST" action="<?= e(route('admin.floorplans.pin.clear', $selected)) ?>" <?php if (! $selected->hasPin()): ?> hidden <?php endif; ?> class="mt-xs">
                                <?= csrf_field() ?>
                                <?= method_field('DELETE') ?>
                                <input type="hidden" name="scope" value="<?= e($gedungParam) ?>">
                                <button type="submit" class="btn-danger-outline btn-sm w-full">Hapus Pin dari Denah</button>
                            </form>
                        <?php endif; ?>
                    </section>

                    
                    <section id="upload-denah" class="mx-card flex flex-col gap-sm p-lg" aria-label="Unggah gambar denah lantai">
                        <div class="flex items-center justify-between gap-sm">
                            <h2 class="font-label text-[14px] font-bold text-on-surface">Gambar Denah Lantai</h2>
                            <span class="floating-pill font-code text-[11px]"><?= e($building?->code ?? 'FTK') ?> · <?= e($floorText) ?></span>
                        </div>
                        <form method="POST" action="<?= e(route('admin.floorplans.upload')) ?>" data-fp-preserve-scroll enctype="multipart/form-data" class="flex flex-col gap-sm" data-submitting="Mengunggah denah…">
                            <?= csrf_field() ?>
                            <?php if ($allBuildings): ?>
                                <div class="flex flex-col gap-xs">
                                    <label for="denah_building" class="field-label text-[12px]">Gedung Tujuan</label>
                                    <select id="denah_building" name="building_id" required class="input py-xs text-[13px]">
                                        <?php foreach ($buildings as $bOpt): ?>
                                            <option value="<?= e($bOpt->id) ?>" <?= (($selected?->building_id ?? ($buildings[0] ?? null)?->id) === $bOpt->id) ? 'selected' : '' ?>><?= e($bOpt->name) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php else: ?>
                                <input type="hidden" name="building_id" value="<?= e($building->id) ?>">
                            <?php endif; ?>
                            <input type="hidden" name="floor" value="<?= e($floorParam) ?>">
                            <div class="flex flex-col gap-xs">
                                <label for="denah_label" class="field-label text-[12px]">Label Denah (opsional)</label>
                                <input id="denah_label" name="label" maxlength="100" value="<?= e(old('label', $floorPlan?->label)) ?>" placeholder="Contoh: Denah Gedung C Lt. 2" class="input py-xs text-[13px]">
                            </div>
                            <div class="flex flex-col gap-xs">
                                <label for="denah_image" class="field-label text-[12px]">File Gambar (PNG, JPG, WEBP · Maks 5 MB)</label>
                                <input id="denah_image" type="file" name="image" accept="image/png,image/jpeg,image/webp" required class="input py-xs text-[12px]">
                                <?php if ($errors->floorplanUpload->has('image')): ?>
                                    <p class="field-error"><?= e($errors->floorplanUpload->first('image')) ?></p>
                                <?php endif; ?>
                            </div>
                            <button type="submit" class="btn-secondary btn-sm mt-sm w-full">Simpan Gambar Denah</button>
                        </form>
                    </section>

                    <div class="panel p-md">
                        <p class="font-label text-[12px] font-bold text-on-surface">Kebijakan Hak Akses Denah QR</p>
                        <p class="meta text-[12px] mt-xs">Denah dan koordinat pin QR hanya dapat diakses oleh Admin untuk memantau penempatan stiker QR fisik, dan tidak pernah ditampilkan kepada Mahasiswa, Dosen, maupun publik.</p>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>
<?php component_close(); ?>