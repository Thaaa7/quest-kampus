@php
    use App\Support\Format;

    $floorParam = $selectedFloor === null ? 'none' : $selectedFloor;
    $floorText = $selectedFloor === null ? 'Semua / Non-Lantai' : 'Lantai '.$selectedFloor;
@endphp
<x-layouts.technician title="Denah Ruangan &amp; Lokasi QR" active="denah">
    <header class="flex flex-wrap items-start justify-between gap-md">
        <div>
            <div class="flex flex-wrap items-center gap-sm">
                <h1 class="font-headline text-headline text-on-surface">Denah Ruangan &amp; Lokasi QR</h1>
                <span class="floating-pill border-primary/40 bg-primary-container text-on-primary-container text-[11px]">Read-Only · Teknisi</span>
            </div>
            <p class="meta mt-xs">Lihat posisi fisik ruangan, titik stiker QR, dan daftar laporan terbuka di lantai terkait (hanya lihat).</p>
        </div>
        <a href="{{ route('technician.queue') }}" class="btn-secondary btn-sm">
            <x-icon name="assignment" class="h-4 w-4" /> Kembali ke Antrean Masalah
        </a>
    </header>

    {{-- 4 KPI Wave Cards --}}
    <div class="grid grid-cols-1 gap-md sm:grid-cols-2 xl:grid-cols-4">
        <x-kpi-wave-card tone="blue" icon="meeting_room" :badge="$kpi['total_buildings'].' Gedung'" label="Total Ruangan" :value="$kpi['total_rooms']" unit="ruangan" />
        <x-kpi-wave-card tone="amber" icon="handyman" badge="Terbuka" label="Ada Laporan Aktif" :value="$kpi['active_rooms']" unit="ruangan" />
        <x-kpi-wave-card tone="red" icon="error" badge="Prioritas" label="Prioritas Mendesak" :value="$kpi['urgent_rooms']" unit="ruangan" />
        <x-kpi-wave-card tone="green" icon="qr_code_2" badge="Terpetakan" label="Pin Denah Tersedia" :value="$kpi['pinned_rooms']" unit="titik" />
    </div>

    @if (! $building)
        <section class="card px-lg py-3xl text-center">
            <p class="font-title text-title">Belum ada data gedung terdaftar.</p>
            <p class="meta mt-xs">Hubungi Admin Sarpras untuk menambahkan data gedung dan ruangan.</p>
        </section>
    @else
        {{-- Filter Gedung, Lantai & Pencarian --}}
        <section class="card flex flex-col gap-md p-md" aria-label="Filter gedung dan lantai">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih gedung">
                    @foreach ($buildings as $b)
                        <a href="{{ route('technician.floorplans.index', ['gedung' => $b->id]) }}"
                           @class(['chip', 'chip-active' => $building->id === $b->id])>{{ $b->name }}</a>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih lantai">
                    @foreach ($floors as $fl)
                        @php $fKey = $fl === null ? 'none' : $fl; @endphp
                        <a href="{{ route('technician.floorplans.index', ['gedung' => $building->id, 'lantai' => $fKey]) }}"
                           @class(['chip font-code text-[12px]', 'chip-active' => $selectedFloor === $fl])>
                            {{ $fl === null ? 'Non-Lantai' : 'Lt. '.$fl }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-md border-t border-outline-variant pt-sm sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                <form method="GET" action="{{ route('technician.floorplans.index') }}" class="flex flex-col gap-sm sm:flex-row sm:items-center">
                    <input type="hidden" name="gedung" value="{{ $building->id }}">
                    <input type="hidden" name="lantai" value="{{ $floorParam }}">
                    <div class="relative w-full sm:w-[300px]">
                        <label for="tech-denah-search" class="sr-only">Cari ruangan</label>
                        <x-icon name="search" class="pointer-events-none absolute left-md top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
                        <input id="tech-denah-search" type="search" name="q" value="{{ $search }}" placeholder="Cari kode ruangan atau lokasi tempel..." class="input py-[8px] pl-[36px] text-[13px]">
                    </div>
                    <div class="flex items-center gap-sm">
                        <button type="submit" class="btn-secondary btn-sm flex-1 sm:flex-none">Cari</button>
                        @if ($search !== '')
                            <a href="{{ route('technician.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam]) }}" class="btn-ghost btn-sm">Reset</a>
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
            <section class="card flex flex-col gap-md p-lg overflow-hidden" aria-label="Kanvas denah ruangan">
                <div class="flex flex-wrap items-center justify-between gap-sm">
                    <div class="flex flex-wrap items-center gap-sm">
                        <h2 class="section-title">{{ $floorPlan?->label ?: 'Denah '.$building->name.' · '.$floorText }}</h2>
                        <span class="floating-pill text-[11px]">{{ $pinnedRooms->count() }}/{{ $rooms->count() }} pin lokasi</span>
                    </div>
                    <div class="flex items-center gap-xs">
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="out" aria-label="Perkecil denah">-</button>
                        <span class="font-code text-[12px] text-on-surface-variant px-xs" data-map-zoom-label>100%</span>
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="in" aria-label="Perbesar denah">+</button>
                    </div>
                </div>

                <div class="overflow-auto rounded-xl border border-outline-variant bg-surface-inset">
                    <div data-floorplan-canvas data-edit-mode="false" class="relative min-h-[320px] sm:min-h-[460px] w-full origin-top-left transition-transform">
                        @if ($floorPlan)
                            <img src="{{ route('technician.floorplans.image', $floorPlan) }}"
                                 alt="Denah {{ $building->name }} {{ $floorText }}"
                                 class="block h-full w-full min-h-[320px] sm:min-h-[460px] object-contain select-none pointer-events-none">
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
                                    KORIDOR UTAMA · {{ strtoupper($building->name) }} ({{ strtoupper($floorText) }})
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
                                $ringClass = $isSelectedPin
                                    ? 'border-primary ring-4 ring-primary/25 z-20'
                                    : match ($pinRoom->conditionStatus()) {
                                        'mendesak' => 'border-accent',
                                        'aktif' => 'border-secondary-fill',
                                        default => 'border-success',
                                    };
                            @endphp
                            <a href="{{ route('technician.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $pinRoom->id]) }}"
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
            <aside class="flex flex-col gap-md">
                @if ($selected)
                    <section class="card flex flex-col gap-md p-lg" aria-label="Detail ruangan dan laporan aktif">
                        <x-wave-card :tone="$selected->conditionTone()" padding="p-md">
                            <div class="flex items-start justify-between gap-sm">
                                <div>
                                    <span class="font-code text-[12px] font-bold text-on-surface/80">{{ $selected->code }}</span>
                                    <h2 class="font-headline text-[18px] font-bold text-on-surface">{{ $selected->name }}</h2>
                                    <p class="font-caption text-[12px] text-on-surface/80">{{ $selected->location() }}</p>
                                </div>
                                <span class="floating-pill text-[11px]">{{ $selected->conditionLabel() }}</span>
                            </div>
                        </x-wave-card>

                        <dl class="divide-y divide-outline-variant text-[13px]">
                            <div class="flex items-center justify-between gap-sm py-sm">
                                <dt class="meta">Koordinat Pin QR</dt>
                                <dd class="font-code font-medium text-on-surface">
                                    {{ $selected->hasPin() ? 'X '.number_format($selected->qr_pin_x, 1).'% · Y '.number_format($selected->qr_pin_y, 1).'%' : 'Belum dipetakan Admin' }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-sm py-sm">
                                <dt class="meta">Lokasi Tempel QR</dt>
                                <dd class="font-medium text-on-surface text-right">{{ $selected->qr_location_note ?: 'Belum ada catatan' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-sm py-sm">
                                <dt class="meta">Status Stiker QR</dt>
                                <dd class="font-medium text-on-surface">{{ $selected->qrPinLabel() }}</dd>
                            </div>
                        </dl>

                        <div class="flex flex-col gap-sm border-t border-outline-variant pt-md">
                            <div class="flex items-center justify-between">
                                <h3 class="font-label text-[13px] font-bold text-on-surface">Laporan Terbuka di Ruangan Ini</h3>
                                <span class="font-code text-[12px] text-on-surface-variant">{{ $selected->openReports->count() }}</span>
                            </div>
                            @forelse ($selected->openReports as $openReport)
                                <a href="{{ route('technician.ticket', $openReport) }}"
                                   class="flex flex-col gap-xs rounded-xl border border-outline-variant bg-surface-inset p-md hover:border-primary">
                                    <div class="flex items-center justify-between gap-xs">
                                        <span class="font-code text-[12px] font-bold text-primary">#{{ $openReport->number }}</span>
                                        <x-stamp :status="$openReport->stamp()" />
                                    </div>
                                    <p class="font-label text-[13px] font-medium text-on-surface">{{ $openReport->description }}</p>
                                    <span class="meta">{{ $openReport->categoryShort() }} · {{ $openReport->confirmations_count }} konfirmasi &middot; Buka Tiket &rarr;</span>
                                </a>
                            @empty
                                <p class="panel p-md text-center meta">Tidak ada laporan kerusakan aktif di ruangan ini.</p>
                            @endforelse
                        </div>
                    </section>
                @endif

                <div class="card flex flex-col gap-sm p-md" aria-label="Daftar ruangan di lantai ini">
                    <h3 class="font-label text-[13px] font-bold text-on-surface">Daftar Ruangan {{ $floorText }} ({{ $rooms->count() }})</h3>
                    <div class="flex max-h-[200px] flex-col gap-xs overflow-y-auto pr-xs">
                        @foreach ($rooms as $rItem)
                            @php $isSel = $selected && $selected->id === $rItem->id; @endphp
                            <a href="{{ route('technician.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $rItem->id]) }}"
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
