@php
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
            'openReports' => $r->openReports->map(fn ($rep) => [
                'number' => $rep->number,
                'stamp' => $rep->stamp(),
                'description' => $rep->description,
                'categoryShort' => $rep->categoryShort(),
                'confirmationsCount' => $rep->confirmations_count ?? 0,
                'ticketUrl' => route('technician.ticket', $rep),
            ])->values()->all(),
        ];
    };
@endphp
<x-layouts.technician title="Denah Ruangan &amp; Lokasi QR" active="denah" flush-top>
    <x-slot:hero>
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
                <a href="{{ route('technician.queue') }}" class="btn-brand-ghost btn-sm shrink-0">
                    <x-icon name="assignment" class="h-4 w-4" /> Kembali ke Antrean Masalah
                </a>
            </div>
        </section>
    </x-slot:hero>

    {{-- 4 KPI Bento Cards --}}
    <div class="grid grid-cols-2 gap-sm sm:gap-md xl:grid-cols-4">
        <x-kpi-wave-card tone="blue" icon="meeting_room" :badge="$kpi['total_buildings'].' Gedung'" label="Total Ruangan" :value="$kpi['total_rooms']" unit="ruangan" />
        <x-kpi-wave-card tone="amber" icon="handyman" badge="Terbuka" label="Ada Laporan Aktif" :value="$kpi['active_rooms']" unit="ruangan" />
        <x-kpi-wave-card tone="red" icon="error" badge="Prioritas" label="Prioritas Mendesak" :value="$kpi['urgent_rooms']" unit="ruangan" />
        <x-kpi-wave-card tone="green" icon="qr_code_2" badge="Terpetakan" label="Pin Denah Tersedia" :value="$kpi['pinned_rooms']" unit="titik" />
    </div>

    @if ($buildings->isEmpty())
        <section class="mx-card px-lg py-3xl text-center">
            <p class="font-title text-title">Belum ada data gedung terdaftar.</p>
            <p class="meta mt-xs">Hubungi Admin Sarpras untuk menambahkan data gedung dan ruangan.</p>
        </section>
    @else
        {{-- Filter Gedung, Lantai & Pencarian --}}
        <section class="mx-card flex flex-col gap-md p-md sm:p-lg" aria-label="Filter gedung dan lantai">
            <div class="flex flex-wrap items-center justify-between gap-md">
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih gedung">
                    <a href="{{ route('technician.floorplans.index', ['gedung' => 'semua', 'lantai' => $floorParam]) }}"
                       data-fp-preserve-scroll
                       @class(['mx-pill', 'mx-pill-active' => $allBuildings])>Semua Gedung (FTK)</a>
                    @foreach ($buildings as $b)
                        <a href="{{ route('technician.floorplans.index', ['gedung' => $b->id]) }}"
                           data-fp-preserve-scroll
                           @class(['mx-pill', 'mx-pill-active' => ! $allBuildings && $building?->id === $b->id])>{{ $b->name }}</a>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih lantai">
                    @foreach ($floors as $fl)
                        @php $fKey = $fl === null ? 'none' : $fl; @endphp
                        <a href="{{ route('technician.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $fKey]) }}"
                           data-fp-preserve-scroll
                           @class(['mx-pill font-code text-[12px]', 'mx-pill-active' => $selectedFloor === $fl])>
                            {{ $fl === null ? 'Non-Lantai' : 'Lt. '.$fl }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-md border-t border-outline-variant pt-md sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                <form method="GET" action="{{ route('technician.floorplans.index') }}" data-fp-preserve-scroll class="flex flex-col gap-sm sm:flex-row sm:flex-wrap sm:items-center">
                    <input type="hidden" name="gedung" value="{{ $gedungParam }}">
                    <input type="hidden" name="lantai" value="{{ $floorParam }}">
                    <div class="relative w-full sm:w-[260px]">
                        <label for="tech-denah-search" class="sr-only">Cari ruangan</label>
                        <x-icon name="search" class="pointer-events-none absolute left-md top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
                        <input id="tech-denah-search" type="search" name="q" value="{{ $search }}" placeholder="Cari kode ruangan atau lokasi tempel..." class="input py-[8px] pl-[36px] text-[13px]">
                    </div>
                    <select name="status" aria-label="Filter kondisi ruangan" class="input w-full sm:w-[175px] py-[8px] text-[13px]">
                        <option value="">Semua Kondisi</option>
                        <option value="mendesak" @selected($statusFilter === 'mendesak')>Mendesak</option>
                        <option value="aktif" @selected($statusFilter === 'aktif')>Ada Laporan Aktif</option>
                        <option value="normal" @selected($statusFilter === 'normal')>Normal</option>
                        <option value="belum_dipin" @selected($statusFilter === 'belum_dipin')>Belum Dipetakan</option>
                    </select>
                    <div class="flex items-center gap-sm">
                        <button type="submit" class="btn-secondary btn-sm flex-1 sm:flex-none">Terapkan</button>
                        @if ($search !== '' || $statusFilter !== '')
                            <a href="{{ route('technician.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam]) }}" data-fp-preserve-scroll class="btn-ghost btn-sm">Reset</a>
                        @endif
                    </div>
                </form>

                <div class="flex flex-wrap items-center gap-md font-caption text-[12px] text-on-surface-variant">
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-success"></span> Normal</span>
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-secondary-fill"></span> Ada Laporan Aktif</span>
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-accent"></span> Mendesak</span>
                </div>
            </div>
        </section>

        {{-- Workspace 2 Kolom: Kanvas Denah (Read-Only) + Panel Detail Ruangan --}}
        <div class="grid items-start gap-lg xl:grid-cols-[1fr_380px]">
            <section class="mx-card flex min-w-0 flex-col gap-md p-lg overflow-hidden" aria-label="Kanvas denah ruangan">
                <div class="flex flex-wrap items-center justify-between gap-sm">
                    <div class="flex flex-wrap items-center gap-sm">
                        <h2 class="section-title">{{ $floorPlan?->label ?: 'Denah '.$scopeTitle.' · '.$floorText }}</h2>
                        <span class="floating-pill text-[11px]">{{ $pinnedRooms->count() }}/{{ $rooms->count() }} pin lokasi</span>
                    </div>
                    <div class="flex items-center gap-xs">
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="out" aria-label="Perkecil denah">-</button>
                        <span class="font-code text-[12px] text-on-surface-variant px-xs" data-map-zoom-label>100%</span>
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="in" aria-label="Perbesar denah">+</button>
                    </div>
                </div>

                <div class="overflow-auto rounded-xl border border-outline-variant bg-surface-inset">
                    <div data-floorplan-canvas data-edit-mode="false" @class(['relative w-full origin-top-left transition-transform', 'min-h-[320px] sm:min-h-[460px]' => ! $imageUrl])>
                        @if ($imageUrl)
                            <img src="{{ $imageUrl }}"
                                 alt="Denah {{ $scopeTitle }} {{ $floorText }}"
                                 class="block h-auto w-full select-none pointer-events-none">
                        @else
                            <div class="flex min-h-[320px] sm:min-h-[460px] flex-col justify-between gap-md p-lg select-none pointer-events-none">
                                <div class="grid gap-md sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($rooms->filter(fn ($r, $i) => $i % 2 === 0) as $rm)
                                        @php
                                            $bColor = match ($rm->conditionStatus()) {
                                                'mendesak' => 'border-accent/50',
                                                'aktif' => 'border-secondary-fill/50',
                                                default => 'border-success/50',
                                            };
                                        @endphp
                                        <div @class(['rounded-xl border bg-surface p-md min-h-[140px]', $bColor, 'ring-2 ring-primary/40' => $selected?->id === $rm->id])>
                                            <span class="font-code text-[12px] font-bold text-primary">{{ $rm->code }}</span>
                                            <p class="font-label text-[13px] font-semibold text-on-surface mt-xs">{{ $rm->name }}</p>
                                            <p class="meta text-[11px] mt-xs">{{ $rm->openReports->count() }} laporan terbuka</p>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="flex h-12 items-center justify-center rounded-lg border border-outline-variant bg-surface-muted font-code text-[11px] font-bold tracking-wider text-on-surface-variant">
                                    KORIDOR UTAMA · {{ strtoupper($scopeTitle) }} ({{ strtoupper($floorText) }})
                                </div>

                                <div class="grid gap-md sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($rooms->filter(fn ($r, $i) => $i % 2 === 1) as $rm)
                                        @php
                                            $bColor = match ($rm->conditionStatus()) {
                                                'mendesak' => 'border-accent/50',
                                                'aktif' => 'border-secondary-fill/50',
                                                default => 'border-success/50',
                                            };
                                        @endphp
                                        <div @class(['rounded-xl border bg-surface p-md min-h-[140px]', $bColor, 'ring-2 ring-primary/40' => $selected?->id === $rm->id])>
                                            <span class="font-code text-[12px] font-bold text-primary">{{ $rm->code }}</span>
                                            <p class="font-label text-[13px] font-semibold text-on-surface mt-xs">{{ $rm->name }}</p>
                                            <p class="meta text-[11px] mt-xs">{{ $rm->openReports->count() }} laporan terbuka</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Pin Ruangan Berdasarkan Kondisi & Titik Lokasi QR --}}
                        @foreach ($pinnedRooms as $pinRoom)
                            @php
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
                            @endphp
                            <a href="{{ route('technician.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $pinRoom->id]) }}"
                               data-fp-select="{{ $pinRoom->id }}"
                               data-fp-room='@json($roomPayload($pinRoom))'
                               data-pin-id="{{ $pinRoom->id }}"
                               data-pin-idle-border="{{ $idleBorder }}"
                               style="left: {{ $pinRoom->qr_pin_x }}%; top: {{ $pinRoom->qr_pin_y }}%;"
                               title="{{ $pinRoom->code }} · {{ $pinRoom->name }} ({{ $pinRoom->conditionLabel() }})"
                               @class(['absolute -translate-x-1/2 -translate-y-1/2 inline-flex items-center gap-[5px] rounded-full border-2 bg-surface px-sm py-[3px] shadow-md transition-transform hover:scale-105', $ringClass])>
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $dotClass }}"></span>
                                <span class="font-code text-[11px] font-bold text-on-surface whitespace-nowrap">{{ $pinRoom->code }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Panel Detail Ruangan & Laporan Aktif (Read-Only) --}}
            <aside class="flex min-w-0 flex-col gap-md">
                @if ($selected)
                    <section data-fp-tech-inspector class="mx-card flex flex-col gap-md p-lg" aria-label="Detail ruangan dan laporan aktif">
                        <x-wave-card :tone="$selected->conditionTone()" padding="p-md" data-fp-wave>
                            <div class="flex items-start justify-between gap-sm">
                                <div>
                                    <span data-fp-code class="font-code text-[12px] font-bold text-on-surface-variant">{{ $selected->code }}</span>
                                    <h2 data-fp-name class="font-headline text-[18px] font-bold text-on-surface">{{ $selected->name }}</h2>
                                    <p data-fp-location class="font-caption text-[12px] text-on-surface-variant">{{ $selected->location() }}</p>
                                </div>
                                <span data-fp-condition-label class="pill-muted text-[11px]">{{ $selected->conditionLabel() }}</span>
                            </div>
                        </x-wave-card>

                        <dl class="divide-y divide-outline-variant text-[13px]">
                            <div class="flex items-center justify-between gap-sm py-sm">
                                <dt class="meta">Koordinat Pin QR</dt>
                                <dd data-fp-coords class="font-code font-medium text-on-surface">
                                    {{ $selected->hasPin() ? 'X '.number_format($selected->qr_pin_x, 1).'% · Y '.number_format($selected->qr_pin_y, 1).'%' : 'Belum dipetakan Admin' }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-sm py-sm">
                                <dt class="meta">Lokasi Tempel QR</dt>
                                <dd data-fp-location-note class="font-medium text-on-surface text-right">{{ $selected->qr_location_note ?: 'Belum ada catatan' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-sm py-sm">
                                <dt class="meta">Status Stiker QR</dt>
                                <dd data-fp-qr-status class="font-medium text-on-surface">{{ $selected->qrPinLabel() }}</dd>
                            </div>
                        </dl>

                        <div class="flex flex-col gap-sm border-t border-outline-variant pt-md">
                            <div class="flex items-center justify-between">
                                <h3 class="font-label text-[13px] font-bold text-on-surface">Laporan Terbuka di Ruangan Ini</h3>
                                <span data-fp-open-count class="font-code text-[12px] text-on-surface-variant">{{ $selected->openReports->count() }}</span>
                            </div>
                            <div data-fp-open-list class="flex flex-col gap-sm">
                                @forelse ($selected->openReports as $openReport)
                                    <a href="{{ route('technician.ticket', $openReport) }}"
                                       class="flex flex-col gap-xs rounded-xl border border-outline-variant bg-surface-inset p-md hover:border-primary">
                                        <div class="flex items-center justify-between gap-xs">
                                            <span class="font-code text-[12px] font-bold text-primary">#{{ $openReport->number }}</span>
                                            <x-stamp :status="$openReport->stamp()" />
                                        </div>
                                        <p class="font-label text-[13px] font-medium text-on-surface">{{ $openReport->description }}</p>
                                        <span class="meta">{{ $openReport->categoryShort() }} · {{ $openReport->confirmations_count }} konfirmasi · Buka Tiket</span>
                                    </a>
                                @empty
                                    <p class="panel p-md text-center meta">Tidak ada laporan kerusakan aktif di ruangan ini.</p>
                                @endforelse
                            </div>
                        </div>
                    </section>
                @endif

                <div class="mx-card flex flex-col gap-sm p-md" aria-label="Daftar ruangan di lantai ini">
                    <h3 class="font-label text-[13px] font-bold text-on-surface">Daftar Ruangan {{ $floorText }} ({{ $rooms->count() }})</h3>
                    <div class="flex max-h-[200px] flex-col gap-xs overflow-y-auto pr-xs">
                        @foreach ($rooms as $rItem)
                            @php $isSel = $selected && $selected->id === $rItem->id; @endphp
                            <a href="{{ route('technician.floorplans.index', ['gedung' => $gedungParam, 'lantai' => $floorParam, 'ruang' => $rItem->id]) }}"
                               data-fp-select="{{ $rItem->id }}"
                               data-fp-room='@json($roomPayload($rItem))'
                               data-list-room-id="{{ $rItem->id }}"
                               @class(['flex items-center justify-between gap-sm rounded-lg border px-md py-xs text-[12px]', 'border-primary bg-primary-container text-on-primary-container' => $isSel, 'border-outline-variant bg-surface-inset text-on-surface hover:border-outline' => ! $isSel])>
                                <span class="font-code font-bold">{{ $rItem->code }}</span>
                                <span class="meta">{{ $rItem->openReports->count() }} aktif</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    @endif
</x-layouts.technician>
