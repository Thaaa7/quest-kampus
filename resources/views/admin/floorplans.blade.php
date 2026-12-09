@php
    use App\Support\Format;

    $floorParam = $selectedFloor === null ? 'none' : $selectedFloor;
    $floorText = $selectedFloor === null ? 'Semua / Non-Lantai' : 'Lantai '.$selectedFloor;
    $isEdit = $mode === 'edit';
@endphp
<x-layouts.admin title="Denah Penempatan QR" active="floorplans">
    <header class="flex flex-wrap items-start justify-between gap-md">
        <div>
            <div class="flex flex-wrap items-center gap-sm">
                <h1 class="font-headline text-headline text-on-surface">Denah Penempatan QR Ruangan</h1>
                <span class="floating-pill border-primary/40 bg-primary-container text-on-primary-container text-[11px]">Khusus Admin</span>
            </div>
            <p class="meta mt-xs">Pantau posisi fisik stiker QR per gedung dan lantai. Hanya tersedia untuk peran Admin.</p>
        </div>
        @if ($building)
            <div class="flex flex-wrap items-center gap-sm">
                <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $selected?->id, 'mode' => 'edit']) }}#upload-denah"
                   class="btn-secondary btn-sm">
                    <x-icon name="photo_camera" class="h-4 w-4" /> Unggah Denah Lantai
                </a>
                @if ($isEdit)
                    <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $selected?->id]) }}"
                       class="btn-secondary btn-sm">Selesai Edit</a>
                @else
                    <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $selected?->id, 'mode' => 'edit']) }}"
                       class="btn-primary btn-sm">
                        <x-icon name="edit" class="h-4 w-4" /> Mode Edit Pin
                    </a>
                @endif
            </div>
        @endif
    </header>

    {{-- 4 KPI Wave Cards --}}
    <div class="grid grid-cols-1 gap-md sm:grid-cols-2 xl:grid-cols-4">
        <x-kpi-wave-card tone="blue" icon="meeting_room" :badge="$kpi['total_buildings'].' Gedung'" label="Total Ruangan" :value="$kpi['total_rooms']" unit="ruangan" />
        <x-kpi-wave-card tone="green" icon="qr_code_2" :badge="$kpi['installed_pct'].'% Tercetak'" label="QR Terpasang" :value="$kpi['installed']" unit="ruangan" />
        <x-kpi-wave-card tone="amber" icon="print" badge="Perlu Cetak" label="Belum Dicetak / Reset" :value="$kpi['unprinted'] + $kpi['reset_needed']" unit="ruangan" />
        <x-kpi-wave-card tone="red" icon="qr_code_scanner" :badge="$unpinnedRooms->count().' di lantai ini'" label="Belum Dipetakan" :value="$kpi['unpinned']" unit="ruangan" />
    </div>

    @if (! $building)
        <section class="card px-lg py-3xl text-center">
            <p class="font-title text-title">Belum ada gedung terdaftar.</p>
            <p class="meta mt-xs">Tambahkan gedung dan ruangan terlebih dahulu di menu Gedung / Ruangan.</p>
        </section>
    @else
        {{-- Bar Filter Gedung, Lantai & Pencarian --}}
        <section class="card flex flex-col gap-md p-md" aria-label="Filter gedung dan lantai denah">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih gedung">
                    @foreach ($buildings as $b)
                        <a href="{{ route('admin.floorplans.index', ['gedung' => $b->id, 'mode' => $mode]) }}"
                           @class(['chip', 'chip-active' => $building->id === $b->id])>{{ $b->name }}</a>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center gap-xs" role="navigation" aria-label="Pilih lantai">
                    @foreach ($floors as $fl)
                        @php $fKey = $fl === null ? 'none' : $fl; @endphp
                        <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $fKey, 'mode' => $mode]) }}"
                           @class(['chip font-code text-[12px]', 'chip-active' => $selectedFloor === $fl])>
                            {{ $fl === null ? 'Non-Lantai' : 'Lt. '.$fl }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col gap-md border-t border-outline-variant pt-sm sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                <form method="GET" action="{{ route('admin.floorplans.index') }}" class="flex flex-col gap-sm sm:flex-row sm:items-center">
                    <input type="hidden" name="gedung" value="{{ $building->id }}">
                    <input type="hidden" name="lantai" value="{{ $floorParam }}">
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <div class="relative w-full sm:w-[300px]">
                        <label for="denah-search" class="sr-only">Cari ruangan di denah</label>
                        <x-icon name="search" class="pointer-events-none absolute left-md top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
                        <input id="denah-search" type="search" name="q" value="{{ $search }}" placeholder="Cari kode ruangan atau lokasi tempel..." class="input py-[8px] pl-[36px] text-[13px]">
                    </div>
                    <div class="flex items-center gap-sm">
                        <button type="submit" class="btn-secondary btn-sm flex-1 sm:flex-none">Cari</button>
                        @if ($search !== '')
                            <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'mode' => $mode]) }}" class="btn-ghost btn-sm">Reset</a>
                        @endif
                    </div>
                </form>

                <div class="flex flex-wrap items-center gap-md font-caption text-[12px] text-on-surface-variant">
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-success"></span> QR Terpasang</span>
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-secondary-fill"></span> Belum Dicetak</span>
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-accent"></span> Reset / Cetak Ulang</span>
                </div>
            </div>
        </section>

        @if ($isEdit)
            <x-wave-card tone="blue" padding="p-lg">
                <div class="flex flex-wrap items-center justify-between gap-md">
                    <div>
                        <p class="font-label text-[15px] font-bold text-on-surface">
                            Mode Edit Pin Aktif &mdash; {{ $building->name }} · {{ $floorText }}
                        </p>
                        <p class="font-caption text-[13px] text-on-surface/80">
                            Pilih ruangan di panel kanan lalu klik titik posisi stiker QR di atas kanvas denah untuk mengisi koordinat X/Y secara otomatis.
                        </p>
                    </div>
                    <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $selected?->id]) }}"
                       class="btn-secondary btn-sm">Batal &amp; Kembali</a>
                </div>
            </x-wave-card>
        @endif

        {{-- Workspace 2 Kolom: Kanvas Denah + Panel Inspektor / Edit --}}
        <div class="grid items-start gap-lg xl:grid-cols-[1fr_380px]">
            {{-- Kolom Kiri: Kanvas Denah QR --}}
            <section @class(['card flex flex-col gap-md p-lg overflow-hidden', 'border-primary border-dashed border-2' => $isEdit]) aria-label="Kanvas denah penempatan QR">
                <div class="flex flex-wrap items-center justify-between gap-sm">
                    <div class="flex flex-wrap items-center gap-sm">
                        <h2 class="section-title">{{ $floorPlan?->label ?: 'Denah '.$building->name.' · '.$floorText }}</h2>
                        <span class="floating-pill text-[11px]">{{ $pinnedRooms->count() }}/{{ $rooms->count() }} dipetakan</span>
                    </div>
                    <div class="flex items-center gap-xs">
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="out" aria-label="Perkecil denah">-</button>
                        <span class="font-code text-[12px] text-on-surface-variant px-xs" data-map-zoom-label>100%</span>
                        <button type="button" class="btn-secondary btn-sm px-sm font-code" data-map-zoom="in" aria-label="Perbesar denah">+</button>
                    </div>
                </div>

                <div class="overflow-auto rounded-xl border border-outline-variant bg-surface-inset">
                    <div data-floorplan-canvas
                         data-edit-mode="{{ $isEdit ? 'true' : 'false' }}"
                         @class(['relative min-h-[320px] sm:min-h-[460px] w-full origin-top-left transition-transform', 'cursor-crosshair' => $isEdit])>
                        @if ($floorPlan)
                            <img src="{{ route('admin.floorplans.image', $floorPlan) }}"
                                 alt="Denah {{ $building->name }} {{ $floorText }}"
                                 class="block h-full w-full min-h-[320px] sm:min-h-[460px] object-contain select-none pointer-events-none">
                        @else
                            {{-- Denah Skematik Bawaan dari Daftar Ruangan Lantai Ini --}}
                            <div class="flex min-h-[320px] sm:min-h-[460px] flex-col justify-between gap-md p-lg select-none pointer-events-none">
                                <div class="grid gap-md sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($rooms->filter(fn ($r, $i) => $i % 2 === 0) as $rm)
                                        @php
                                            $bColor = match ($rm->qrPinStatus()) {
                                                'reset' => 'border-accent/50',
                                                'terpasang' => 'border-success/50',
                                                default => 'border-secondary-fill/50',
                                            };
                                        @endphp
                                        <div @class(['rounded-xl border bg-surface p-md min-h-[140px]', $bColor, 'ring-2 ring-primary/40' => $selected?->id === $rm->id])>
                                            <span class="font-code text-[12px] font-bold text-primary">{{ $rm->code }}</span>
                                            <p class="font-label text-[13px] font-semibold text-on-surface mt-xs">{{ $rm->name }}</p>
                                            @if ($rm->qr_location_note)
                                                <p class="meta text-[11px] mt-xs">{{ $rm->qr_location_note }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>

                                <div class="flex h-12 items-center justify-center rounded-lg border border-outline-variant bg-surface-muted font-code text-[11px] font-bold tracking-wider text-on-surface-variant">
                                    KORIDOR UTAMA · {{ strtoupper($building->name) }} ({{ strtoupper($floorText) }})
                                </div>

                                <div class="grid gap-md sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($rooms->filter(fn ($r, $i) => $i % 2 === 1) as $rm)
                                        @php
                                            $bColor = match ($rm->qrPinStatus()) {
                                                'reset' => 'border-accent/50',
                                                'terpasang' => 'border-success/50',
                                                default => 'border-secondary-fill/50',
                                            };
                                        @endphp
                                        <div @class(['rounded-xl border bg-surface p-md min-h-[140px]', $bColor, 'ring-2 ring-primary/40' => $selected?->id === $rm->id])>
                                            <span class="font-code text-[12px] font-bold text-primary">{{ $rm->code }}</span>
                                            <p class="font-label text-[13px] font-semibold text-on-surface mt-xs">{{ $rm->name }}</p>
                                            @if ($rm->qr_location_note)
                                                <p class="meta text-[11px] mt-xs">{{ $rm->qr_location_note }}</p>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Pin QR Ruangan yang Sudah Dipetakan --}}
                        @foreach ($pinnedRooms as $pinRoom)
                            @php
                                $isSelectedPin = $selected && $selected->id === $pinRoom->id;
                                $dotClass = match ($pinRoom->qrPinStatus()) {
                                    'reset' => 'bg-accent',
                                    'terpasang' => 'bg-success',
                                    default => 'bg-secondary-fill',
                                };
                                $ringClass = $isSelectedPin
                                    ? 'border-primary ring-4 ring-primary/25 z-20'
                                    : match ($pinRoom->qrPinStatus()) {
                                        'reset' => 'border-accent',
                                        'terpasang' => 'border-success',
                                        default => 'border-secondary-fill',
                                    };
                            @endphp
                            <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $pinRoom->id, 'mode' => $mode]) }}"
                               @if ($isSelectedPin && $isEdit) data-active-pin @endif
                               style="left: {{ $pinRoom->qr_pin_x }}%; top: {{ $pinRoom->qr_pin_y }}%;"
                               title="{{ $pinRoom->code }} · {{ $pinRoom->name }} ({{ $pinRoom->qrPinLabel() }})"
                               @class(['absolute -translate-x-1/2 -translate-y-1/2 inline-flex items-center gap-[5px] rounded-full border-2 bg-surface px-sm py-[3px] shadow-md transition-transform hover:scale-105', $ringClass])>
                                <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $dotClass }}"></span>
                                <span class="font-code text-[11px] font-bold text-on-surface whitespace-nowrap">{{ $pinRoom->code }}</span>
                            </a>
                        @endforeach

                        @if ($isEdit && $selected && ! $selected->hasPin())
                            <div data-active-pin
                                 style="left: 50%; top: 50%;"
                                 class="pointer-events-none absolute -translate-x-1/2 -translate-y-1/2 z-20 inline-flex items-center gap-[5px] rounded-full border-2 border-primary bg-primary px-sm py-[3px] text-on-primary shadow-lg">
                                <span class="font-code text-[11px] font-bold whitespace-nowrap">PIN BARU: {{ $selected->code }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Kolom Kanan: Inspektor Detail (View) atau Kontrol Pin & Unggah Denah (Edit) --}}
            <aside class="flex flex-col gap-md">
                @if (! $isEdit)
                    @if ($selected)
                        <section class="card flex flex-col gap-md p-lg" aria-label="Detail titik QR ruangan terpilih">
                            <x-wave-card :tone="$selected->qrPinTone()" padding="p-md">
                                <div class="flex items-start justify-between gap-sm">
                                    <div>
                                        <span class="font-code text-[12px] font-bold text-on-surface/80">{{ $selected->code }}</span>
                                        <h2 class="font-headline text-[18px] font-bold text-on-surface">{{ $selected->name }}</h2>
                                        <p class="font-caption text-[12px] text-on-surface/80">{{ $selected->location() }}</p>
                                    </div>
                                    <span class="floating-pill text-[11px]">{{ $selected->qrPinLabel() }}</span>
                                </div>
                            </x-wave-card>

                            <div class="panel flex items-center gap-md p-md">
                                <div class="h-20 w-20 shrink-0 rounded-lg border border-outline bg-white p-1.5 [&>svg]:h-full [&>svg]:w-full">
                                    {!! $selectedQr !!}
                                </div>
                                <div class="min-w-0 flex flex-col gap-[3px]">
                                    <span class="font-label text-[13px] font-bold text-on-surface">Pratinjau Stiker QR</span>
                                    <span class="meta">
                                        {{ $selected->qr_printed_at ? 'Dicetak '.Format::date($selected->qr_printed_at) : 'Belum pernah dicetak' }}
                                    </span>
                                    <span class="font-code text-[12px] text-primary">
                                        {{ $selected->hasPin() ? 'Pin: X '.number_format($selected->qr_pin_x, 1).'% · Y '.number_format($selected->qr_pin_y, 1).'%' : 'Pin belum ditempatkan' }}
                                    </span>
                                </div>
                            </div>

                            <dl class="divide-y divide-outline-variant text-[13px]">
                                <div class="flex items-center justify-between gap-sm py-sm">
                                    <dt class="meta">Lokasi Tempel</dt>
                                    <dd class="font-medium text-on-surface text-right">{{ $selected->qr_location_note ?: 'Belum diisi' }}</dd>
                                </div>
                                <div class="flex items-center justify-between gap-sm py-sm">
                                    <dt class="meta">Kondisi Ruangan</dt>
                                    <dd class="font-semibold text-on-surface">{{ $selected->conditionLabel() }} ({{ $selected->openReports->count() }})</dd>
                                </div>
                            </dl>

                            <form method="POST" action="{{ route('admin.rooms.print') }}" target="_blank" class="mt-xs">
                                @csrf
                                <input type="hidden" name="rooms[]" value="{{ $selected->id }}">
                                <button type="submit" class="btn-primary w-full btn-sm">
                                    <x-icon name="print" class="h-4 w-4" /> Cetak Stiker QR Ruangan
                                </button>
                            </form>

                            <div class="grid grid-cols-2 gap-sm">
                                <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $selected->id, 'mode' => 'edit']) }}"
                                   class="btn-secondary btn-sm">Pindahkan Pin</a>
                                <form method="POST" action="{{ route('admin.floorplans.reset-token', $selected) }}">
                                    @csrf
                                    <button type="submit" class="btn-danger-outline btn-sm w-full">Reset Token QR</button>
                                </form>
                            </div>
                        </section>
                    @endif

                    @if ($unpinnedRooms->isNotEmpty())
                        <x-wave-card tone="red" padding="p-lg">
                            <div class="flex flex-col gap-sm">
                                <div class="flex items-center justify-between gap-sm">
                                    <h3 class="font-label text-[14px] font-bold text-on-surface">Belum Dipetakan di {{ $floorText }}</h3>
                                    <span class="floating-pill font-code text-[11px]">{{ $unpinnedRooms->count() }}</span>
                                </div>
                                <div class="flex flex-col gap-xs">
                                    @foreach ($unpinnedRooms as $uRoom)
                                        <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $uRoom->id, 'mode' => 'edit']) }}"
                                           class="flex items-center justify-between rounded-xl border border-outline-variant bg-surface px-md py-sm text-[12px] hover:border-primary">
                                            <span class="font-code font-semibold text-on-surface">{{ $uRoom->code }} · {{ $uRoom->name }}</span>
                                            <span class="font-label font-bold text-primary shrink-0">Taruh Pin &rarr;</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </x-wave-card>
                    @endif
                @else
                    {{-- Edit Mode Panel: Checklist Ruangan + Simpan Pin --}}
                    <section class="card flex flex-col gap-md p-lg" aria-label="Penempatan pin ruangan">
                        <h2 class="section-title">Penempatan Pin ({{ $rooms->count() }} Ruangan)</h2>

                        <div class="flex max-h-[210px] flex-col gap-xs overflow-y-auto pr-xs">
                            @foreach ($rooms as $rItem)
                                @php $activeItem = $selected && $selected->id === $rItem->id; @endphp
                                <a href="{{ route('admin.floorplans.index', ['gedung' => $building->id, 'lantai' => $floorParam, 'ruang' => $rItem->id, 'mode' => 'edit']) }}"
                                   @class(['flex items-center justify-between gap-sm rounded-xl border px-md py-sm text-[12px]', 'border-primary bg-primary-container text-on-primary-container' => $activeItem, 'border-outline-variant bg-surface-inset text-on-surface hover:border-outline' => ! $activeItem])>
                                    <div class="min-w-0">
                                        <span class="block font-code font-bold">{{ $rItem->code }}</span>
                                        <span class="block truncate text-[11px] opacity-80">{{ $rItem->name }}</span>
                                    </div>
                                    <span class="font-code text-[11px] shrink-0">
                                        {{ $rItem->hasPin() ? 'X '.round($rItem->qr_pin_x).'% Y '.round($rItem->qr_pin_y).'%' : 'Belum dipin' }}
                                    </span>
                                </a>
                            @endforeach
                        </div>

                        @if ($selected)
                            <form method="POST" action="{{ route('admin.floorplans.pin.save', $selected) }}" class="flex flex-col gap-sm border-t border-outline-variant pt-md" data-submitting="Menyimpan pin…">
                                @csrf
                                <div class="flex items-center justify-between gap-sm">
                                    <span class="font-label text-[13px] font-bold text-on-surface">Target: {{ $selected->code }}</span>
                                    <span class="font-code text-[12px] text-primary" data-pin-coords>
                                        X: {{ number_format($selected->qr_pin_x ?? 50, 1) }}% · Y: {{ number_format($selected->qr_pin_y ?? 50, 1) }}%
                                    </span>
                                </div>
                                <div class="grid grid-cols-2 gap-sm">
                                    <div class="flex flex-col gap-xs">
                                        <label for="qr_pin_x" class="field-label text-[12px]">Koordinat X (%)</label>
                                        <input id="qr_pin_x" name="qr_pin_x" type="number" step="0.1" min="0" max="100"
                                               value="{{ old('qr_pin_x', $selected->qr_pin_x ?? 50) }}" required class="input font-code py-xs text-[13px]">
                                    </div>
                                    <div class="flex flex-col gap-xs">
                                        <label for="qr_pin_y" class="field-label text-[12px]">Koordinat Y (%)</label>
                                        <input id="qr_pin_y" name="qr_pin_y" type="number" step="0.1" min="0" max="100"
                                               value="{{ old('qr_pin_y', $selected->qr_pin_y ?? 50) }}" required class="input font-code py-xs text-[13px]">
                                    </div>
                                </div>
                                <div class="flex flex-col gap-xs">
                                    <label for="qr_location_note" class="field-label text-[12px]">Catatan Posisi Fisik Stiker</label>
                                    <input id="qr_location_note" name="qr_location_note" maxlength="150"
                                           value="{{ old('qr_location_note', $selected->qr_location_note) }}"
                                           placeholder="Contoh: Kusen pintu kiri, dekat saklar" class="input py-xs text-[13px]">
                                </div>
                                <button type="submit" class="btn-primary btn-sm mt-sm w-full">Simpan Posisi Pin</button>
                            </form>

                            @if ($selected->hasPin())
                                <form method="POST" action="{{ route('admin.floorplans.pin.clear', $selected) }}" class="mt-xs">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger-outline btn-sm w-full">Hapus Pin dari Denah</button>
                                </form>
                            @endif
                        @endif
                    </section>

                    {{-- Upload Gambar Denah Lantai --}}
                    <section id="upload-denah" class="card flex flex-col gap-sm p-lg" aria-label="Unggah gambar denah lantai">
                        <div class="flex items-center justify-between gap-sm">
                            <h2 class="font-label text-[14px] font-bold text-on-surface">Gambar Denah Lantai</h2>
                            <span class="floating-pill font-code text-[11px]">{{ $building->code }} · {{ $floorText }}</span>
                        </div>
                        <form method="POST" action="{{ route('admin.floorplans.upload') }}" enctype="multipart/form-data" class="flex flex-col gap-sm" data-submitting="Mengunggah denah…">
                            @csrf
                            <input type="hidden" name="building_id" value="{{ $building->id }}">
                            <input type="hidden" name="floor" value="{{ $floorParam }}">
                            <div class="flex flex-col gap-xs">
                                <label for="denah_label" class="field-label text-[12px]">Label Denah (opsional)</label>
                                <input id="denah_label" name="label" maxlength="100" value="{{ old('label', $floorPlan?->label) }}" placeholder="Contoh: Denah Gedung C Lt. 2" class="input py-xs text-[13px]">
                            </div>
                            <div class="flex flex-col gap-xs">
                                <label for="denah_image" class="field-label text-[12px]">File Gambar (PNG, JPG, WEBP · Maks 5 MB)</label>
                                <input id="denah_image" type="file" name="image" accept="image/png,image/jpeg,image/webp" required class="input py-xs text-[12px]">
                                @if ($errors->floorplanUpload->has('image'))
                                    <p class="field-error">{{ $errors->floorplanUpload->first('image') }}</p>
                                @endif
                            </div>
                            <button type="submit" class="btn-secondary btn-sm mt-sm w-full">Simpan Gambar Denah</button>
                        </form>
                    </section>

                    <div class="panel p-md">
                        <p class="font-label text-[12px] font-bold text-on-surface">Kebijakan Hak Akses Denah QR</p>
                        <p class="meta text-[12px] mt-xs">Denah dan koordinat pin QR hanya dapat diakses oleh Admin untuk memantau penempatan stiker QR fisik, dan tidak pernah ditampilkan kepada Mahasiswa, Dosen, maupun publik.</p>
                    </div>
                @endif
            </aside>
        </div>
    @endif
</x-layouts.admin>
