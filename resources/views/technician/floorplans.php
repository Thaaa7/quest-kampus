<?php
    use App\Support\Format;

    $floorParam = $selectedFloor === null ? 'none' : $selectedFloor;
    $floorText = $selectedFloor === null ? 'Semua / Non-Lantai' : 'Lantai '.$selectedFloor;
    $gedungParam = $allBuildings ? 'semua' : $building?->id;
    $scopeTitle = $allBuildings ? 'Semua Gedung FTK' : ($building?->name ?? 'Kampus');

    $roomPayload = function (\App\Models\Room $r): array {
        return [
            'id' => $r->id,
            'code' => $r->code,
            'name' => $r->name,
            'location' => $r->location(),
            'conditionTone' => $r->conditionTone(),
            'conditionLabel' => $r->conditionLabel(),
            'hasPin' => $r->hasPin(),
            'x' => $r->qr_pin_x,
            'y' => $r->qr_pin_y,
            'locationNote' => $r->qr_location_note ?? '',
            'qrPinLabel' => $r->qrPinLabel(),
            'openReports' => array_map(fn ($rep) => [
                'number' => $rep->number,
                'stamp' => $rep->stamp(),
                'description' => $rep->description,
                'categoryShort' => $rep->categoryShort(),
                'confirmationsCount' => $rep->confirmations_count ?? 0,
                'ticketUrl' => route('technician.ticket', $rep),
            ], $r->openReports),
        ];
    };
?>
<?php component_open('layouts.technician', ['title' => 'Denah Ruangan &amp; Lokasi QR', 'active' => 'denah', 'flush-top' => true]); ?>
    <?php slot('hero'); ?>
        <section class="mx-header py-lg sm:py-xl" aria-label="Header Denah Teknisi">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto flex max-w-[1280px] flex-wrap items-start justify-between gap-md px-lg lg:px-xl">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-sm">
                        <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Denah Ruangan &amp; Lokasi QR</h1>
                        <span class="rounded-full bg-white/15 px-md py-[2px] font-label text-[11px] font-semibold text-white">Read-Only · Teknisi</span>
                    </div>
                    <p class="mt-xs font-caption text-[13px] text-white/80">Lihat posisi fisik ruangan, titik stiker QR, dan daftar laporan terbuka di lantai terkait (hanya lihat).</p>
                </div>
                <a href="<?= e(route('technician.queue')) ?>" class="btn-brand-ghost btn-sm shrink-0">
                    <?= icon('assignment', false, 'h-4 w-4') ?> Kembali ke Antrean Masalah
                </a>
            </div>
        </section>
    <?php endslot(); ?>

    
    <div class="grid grid-cols-2 gap-sm sm:gap-md xl:grid-cols-4">
        <?= component('kpi-wave-card', ['tone' => 'blue', 'icon' => 'meeting_room', 'badge' => $kpi['total_buildings'].' Gedung', 'label' => 'Total Ruangan', 'value' => $kpi['total_rooms'], 'unit' => 'ruangan']) ?>
        <?= component('kpi-wave-card', ['tone' => 'amber', 'icon' => 'handyman', 'badge' => 'Terbuka', 'label' => 'Ada Laporan Aktif', 'value' => $kpi['active_rooms'], 'unit' => 'ruangan']) ?>
        <?= component('kpi-wave-card', ['tone' => 'red', 'icon' => 'error', 'badge' => 'Prioritas', 'label' => 'Prioritas Mendesak', 'value' => $kpi['urgent_rooms'], 'unit' => 'ruangan']) ?>
        <?= component('kpi-wave-card', ['tone' => 'green', 'icon' => 'qr_code_2', 'badge' => 'Terpetakan', 'label' => 'Pin Denah Tersedia', 'value' => $kpi['pinned_rooms'], 'unit' => 'titik']) ?>
    </div>

    <?php if (count($buildings) === 0): ?>
        <section class="mx-card px-lg py-3xl text-center">
            <p class="font-title text-title">Belum ada data gedung terdaftar.</p>
            <p class="meta mt-xs">Hubungi Admin Sarpras untuk menambahkan data gedung dan ruangan.</p>
        </section>
    <?php else: ?>
        
        <section class="mx-card flex flex-col gap-md p-md sm:p-lg" aria-label="Filter gedung dan lantai">
            <div class="flex flex-wrap items-center justify-between gap-md">
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih gedung">
                    <a href="<?= e(route('technician.floorplans.index', ['gedung' => 'semua', 'lantai' => $floorParam])) ?>"
                       data-fp-preserve-scroll
                       class="<?= cls(['mx-pill', 'mx-pill-active' => $allBuildings]) ?>">Semua Gedung (FTK)</a>
                    <?php foreach ($buildings as $b): ?>
                        <a href="<?= e(route('technician.floorplans.index', ['gedung' => $b->id])) ?>"
                           data-fp-preserve-scroll
                           class="<?= cls(['mx-pill', 'mx-pill-active' => ! $allBuildings && $building?->id === $b->id]) ?>"><?= e($b->name) ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih lantai">
                    <?php foreach ($floors as $fl): ?>
                        <?php $fKey = $fl === null ? 'none' : $fl; ?>
                        <a href="<?= e(route('technician.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $fKey])) ?>"
                           data-fp-preserve-scroll
                           class="<?= cls(['mx-pill font-code text-[12px]', 'mx-pill-active' => $selectedFloor === $fl]) ?>">
                            <?= e($fl === null ? 'Non-Lantai' : 'Lt. '.$fl) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="flex flex-col gap-md border-t border-outline-variant pt-md sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                <form method="GET" action="<?= e(route('technician.floorplans.index')) ?>" data-fp-preserve-scroll class="flex flex-col gap-sm sm:flex-row sm:flex-wrap sm:items-center">
                    <input type="hidden" name="gedung" value="<?= e($gedungParam) ?>">
                    <input type="hidden" name="lantai" value="<?= e($floorParam) ?>">
                    <div class="relative w-full sm:w-[260px]">
                        <label for="tech-denah-search" class="sr-only">Cari ruangan</label>
                        <?= icon('search', false, 'pointer-events-none absolute left-md top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant') ?>
                        <input id="tech-denah-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari kode ruangan atau lokasi tempel..." class="input py-[8px] pl-[36px] text-[13px]">
                    </div>
                    <select name="status" aria-label="Filter kondisi ruangan" class="input w-full sm:w-[175px] py-[8px] text-[13px]">
                        <option value="">Semua Kondisi</option>
                        <option value="mendesak" <?= ($statusFilter === 'mendesak') ? 'selected' : '' ?>>Mendesak</option>
                        <option value="aktif" <?= ($statusFilter === 'aktif') ? 'selected' : '' ?>>Ada Laporan Aktif</option>
                        <option value="normal" <?= ($statusFilter === 'normal') ? 'selected' : '' ?>>Normal</option>
                        <option value="belum_dipin" <?= ($statusFilter === 'belum_dipin') ? 'selected' : '' ?>>Belum Dipetakan</option>
                    </select>
                    <div class="flex items-center gap-sm">
                        <button type="submit" class="btn-secondary btn-sm flex-1 sm:flex-none">Terapkan</button>
                        <?php if ($search !== '' || $statusFilter !== ''): ?>
                            <a href="<?= e(route('technician.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam])) ?>" data-fp-preserve-scroll class="btn-ghost btn-sm">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="flex flex-wrap items-center gap-md font-caption text-[12px] text-on-surface-variant">
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-success"></span> Normal</span>
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-secondary-fill"></span> Ada Laporan Aktif</span>
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-accent"></span> Mendesak</span>
                </div>
            </div>
        </section>

        
        <div class="grid items-start gap-lg xl:grid-cols-[1fr_380px]">
            <section class="mx-card flex min-w-0 flex-col gap-md p-lg overflow-hidden" aria-label="Kanvas denah ruangan">
                <div class="flex flex-wrap items-center justify-between gap-sm">
                    <div class="flex flex-wrap items-center gap-sm">
                        <h2 class="section-title"><?= e($floorPlan?->label ?: 'Denah '.$scopeTitle.' · '.$floorText) ?></h2>
                        <span class="floating-pill text-[11px]"><?= e(count($pinnedRooms)) ?>/<?= e(count($rooms)) ?> pin lokasi</span>
                    </div>
                    <div class="flex items-center gap-xs">
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="out" aria-label="Perkecil denah">-</button>
                        <span class="font-code text-[12px] text-on-surface-variant px-xs" data-map-zoom-label>100%</span>
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="in" aria-label="Perbesar denah">+</button>
                    </div>
                </div>

                <div class="overflow-auto rounded-xl border border-outline-variant bg-surface-inset">
                    <div data-floorplan-canvas data-edit-mode="false" class="<?= cls(['relative w-full origin-top-left transition-transform', 'min-h-[320px] sm:min-h-[460px]' => ! $imageUrl]) ?>">
                        <?php if ($imageUrl): ?>
                            <img src="<?= e($imageUrl) ?>"
                                 alt="Denah <?= e($scopeTitle) ?> <?= e($floorText) ?>"
                                 class="block h-auto w-full select-none pointer-events-none">
                        <?php else: ?>
                            <div class="flex min-h-[320px] sm:min-h-[460px] flex-col justify-between gap-md p-lg select-none pointer-events-none">
                                <div class="grid gap-md sm:grid-cols-2 lg:grid-cols-3">
                                    <?php foreach (array_filter($rooms, fn ($i) => $i % 2 === 0, ARRAY_FILTER_USE_KEY) as $rm): ?>
                                        <?php
                                            $bColor = match ($rm->conditionStatus()) {
                                                'mendesak' => 'border-accent/50',
                                                'aktif' => 'border-secondary-fill/50',
                                                default => 'border-success/50',
                                            };
                                        ?>
                                        <div class="<?= cls(['rounded-xl border bg-surface p-md min-h-[140px]', $bColor, 'ring-2 ring-primary/40' => $selected?->id === $rm->id]) ?>">
                                            <span class="font-code text-[12px] font-bold text-primary"><?= e($rm->code) ?></span>
                                            <p class="font-label text-[13px] font-semibold text-on-surface mt-xs"><?= e($rm->name) ?></p>
                                            <p class="meta text-[11px] mt-xs"><?= e(count($rm->openReports)) ?> laporan terbuka</p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="flex h-12 items-center justify-center rounded-lg border border-outline-variant bg-surface-muted font-code text-[11px] font-bold tracking-wider text-on-surface-variant">
                                    KORIDOR UTAMA · <?= e(strtoupper($scopeTitle)) ?> (<?= e(strtoupper($floorText)) ?>)
                                </div>

                                <div class="grid gap-md sm:grid-cols-2 lg:grid-cols-3">
                                    <?php foreach (array_filter($rooms, fn ($i) => $i % 2 === 1, ARRAY_FILTER_USE_KEY) as $rm): ?>
                                        <?php
                                            $bColor = match ($rm->conditionStatus()) {
                                                'mendesak' => 'border-accent/50',
                                                'aktif' => 'border-secondary-fill/50',
                                                default => 'border-success/50',
                                            };
                                        ?>
                                        <div class="<?= cls(['rounded-xl border bg-surface p-md min-h-[140px]', $bColor, 'ring-2 ring-primary/40' => $selected?->id === $rm->id]) ?>">
                                            <span class="font-code text-[12px] font-bold text-primary"><?= e($rm->code) ?></span>
                                            <p class="font-label text-[13px] font-semibold text-on-surface mt-xs"><?= e($rm->name) ?></p>
                                            <p class="meta text-[11px] mt-xs"><?= e(count($rm->openReports)) ?> laporan terbuka</p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        
                        <?php foreach ($pinnedRooms as $pinRoom): ?>
                            <?php
                                $isSelectedPin = $selected && $selected->id === $pinRoom->id;
                                $dotClass = match ($pinRoom->conditionStatus()) {
                                    'mendesak' => 'bg-accent',
                                    'aktif' => 'bg-secondary-fill',
                                    default => 'bg-success',
                                };
                                $idleBorder = match ($pinRoom->conditionStatus()) {
                                    'mendesak' => 'border-accent',
                                    'aktif' => 'border-secondary-fill',
                                    default => 'border-success',
                                };
                                $ringClass = $isSelectedPin
                                    ? 'border-primary ring-4 ring-primary/25 z-20'
                                    : $idleBorder;
                            ?>
                            <a href="<?= e(route('technician.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $pinRoom->id])) ?>"
                               data-fp-select="<?= e($pinRoom->id) ?>"
                               data-fp-room='<?= json_attr($roomPayload($pinRoom)) ?>'
                               data-pin-id="<?= e($pinRoom->id) ?>"
                               data-pin-idle-border="<?= e($idleBorder) ?>"
                               style="left: <?= e($pinRoom->qr_pin_x) ?>%; top: <?= e($pinRoom->qr_pin_y) ?>%;"
                               title="<?= e($pinRoom->code) ?> · <?= e($pinRoom->name) ?> (<?= e($pinRoom->conditionLabel()) ?>)"
                               class="<?= cls(['absolute -translate-x-1/2 -translate-y-1/2 inline-flex items-center gap-[5px] rounded-full border-2 bg-surface px-sm py-[3px] shadow-md transition-transform hover:scale-105', $ringClass]) ?>">
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full <?= e($dotClass) ?>"></span>
                                <span class="font-code text-[11px] font-bold text-on-surface whitespace-nowrap"><?= e($pinRoom->code) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            
            <aside class="flex min-w-0 flex-col gap-md">
                <?php if ($selected): ?>
                    <section data-fp-tech-inspector class="mx-card flex flex-col gap-md p-lg" aria-label="Detail ruangan dan laporan aktif">
                        <?php component_open('wave-card', ['tone' => $selected->conditionTone(), 'padding' => 'p-md', 'data-fp-wave' => true]); ?>
                            <div class="flex items-start justify-between gap-sm">
                                <div>
                                    <span data-fp-code class="font-code text-[12px] font-bold text-on-surface-variant"><?= e($selected->code) ?></span>
                                    <h2 data-fp-name class="font-headline text-[18px] font-bold text-on-surface"><?= e($selected->name) ?></h2>
                                    <p data-fp-location class="font-caption text-[12px] text-on-surface-variant"><?= e($selected->location()) ?></p>
                                </div>
                                <span data-fp-condition-label class="pill-muted text-[11px]"><?= e($selected->conditionLabel()) ?></span>
                            </div>
                        <?php component_close(); ?>

                        <dl class="divide-y divide-outline-variant text-[13px]">
                            <div class="flex items-center justify-between gap-sm py-sm">
                                <dt class="meta">Koordinat Pin QR</dt>
                                <dd data-fp-coords class="font-code font-medium text-on-surface">
                                    <?= e($selected->hasPin() ? 'X '.number_format($selected->qr_pin_x, 1).'% · Y '.number_format($selected->qr_pin_y, 1).'%' : 'Belum dipetakan Admin') ?>
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-sm py-sm">
                                <dt class="meta">Lokasi Tempel QR</dt>
                                <dd data-fp-location-note class="font-medium text-on-surface text-right"><?= e($selected->qr_location_note ?: 'Belum ada catatan') ?></dd>
                            </div>
                            <div class="flex items-center justify-between gap-sm py-sm">
                                <dt class="meta">Status Stiker QR</dt>
                                <dd data-fp-qr-status class="font-medium text-on-surface"><?= e($selected->qrPinLabel()) ?></dd>
                            </div>
                        </dl>

                        <div class="flex flex-col gap-sm border-t border-outline-variant pt-md">
                            <div class="flex items-center justify-between">
                                <h3 class="font-label text-[13px] font-bold text-on-surface">Laporan Terbuka di Ruangan Ini</h3>
                                <span data-fp-open-count class="font-code text-[12px] text-on-surface-variant"><?= e(count($selected->openReports)) ?></span>
                            </div>
                            <div data-fp-open-list class="flex flex-col gap-sm">
                                <?php if (count($selected->openReports) > 0): foreach ($selected->openReports as $openReport): ?>
                                    <a href="<?= e(route('technician.ticket', $openReport)) ?>"
                                       class="flex flex-col gap-xs rounded-xl border border-outline-variant bg-surface-inset p-md hover:border-primary">
                                        <div class="flex items-center justify-between gap-xs">
                                            <span class="font-code text-[12px] font-bold text-primary">#<?= e($openReport->number) ?></span>
                                            <?= component('stamp', ['status' => $openReport->stamp()]) ?>
                                        </div>
                                        <p class="font-label text-[13px] font-medium text-on-surface"><?= e($openReport->description) ?></p>
                                        <span class="meta"><?= e($openReport->categoryShort()) ?> · <?= e($openReport->confirmations_count) ?> konfirmasi · Buka Tiket</span>
                                    </a>
                                <?php endforeach; else: ?>
                                    <p class="panel p-md text-center meta">Tidak ada laporan kerusakan aktif di ruangan ini.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <div class="mx-card flex flex-col gap-sm p-md" aria-label="Daftar ruangan di lantai ini">
                    <h3 class="font-label text-[13px] font-bold text-on-surface">Daftar Ruangan <?= e($floorText) ?> (<?= e(count($rooms)) ?>)</h3>
                    <div class="flex max-h-[200px] flex-col gap-xs overflow-y-auto pr-xs">
                        <?php foreach ($rooms as $rItem): ?>
                            <?php $isSel = $selected && $selected->id === $rItem->id; ?>
                            <a href="<?= e(route('technician.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $rItem->id])) ?>"
                               data-fp-select="<?= e($rItem->id) ?>"
                               data-fp-room='<?= json_attr($roomPayload($rItem)) ?>'
                               data-list-room-id="<?= e($rItem->id) ?>"
                               class="<?= cls(['flex items-center justify-between gap-sm rounded-lg border px-md py-xs text-[12px]', 'border-primary bg-primary-container text-on-primary-container' => $isSel, 'border-outline-variant bg-surface-inset text-on-surface hover:border-outline' => ! $isSel]) ?>">
                                <span class="font-code font-bold"><?= e($rItem->code) ?></span>
                                <span class="meta"><?= e(count($rItem->openReports)) ?> aktif</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </aside>
        </div>
    <?php endif; ?>
<?php component_close(); ?>
