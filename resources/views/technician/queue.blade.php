@php
    use App\Models\Report;
    use App\Support\Format;

    $tabs = [
        Report::MENUNGGU => ['Menunggu', $counts[Report::MENUNGGU]],
        Report::SEDANG_DIKERJAKAN => ['Sedang Dikerjakan', $counts[Report::SEDANG_DIKERJAKAN]],
        Report::SELESAI => ['Selesai', $counts[Report::SELESAI]],
        Report::DITOLAK => ['Laporan Bodong', $counts[Report::DITOLAK]],
    ];

    $previewJson = function (Report $r): string {
        $badgeMap = [
            'ditolak' => ['Ditolak / Bodong', 'bg-accent-container text-on-accent-container', 'bg-accent'],
            'selesai' => ['Selesai', 'bg-success-container text-success', 'bg-success'],
            'sedang_dikerjakan' => ['Sedang dikerjakan', 'bg-secondary-container text-secondary', 'bg-secondary-fill'],
            'mendesak' => ['Mendesak', 'bg-accent-container text-on-accent-container', 'bg-accent'],
            'menunggu' => ['Menunggu', 'bg-primary-container text-on-primary-container', 'bg-primary'],
        ];
        [$sLabel, $sClass, $sDot] = $badgeMap[$r->stamp()] ?? $badgeMap['menunggu'];

        return json_encode([
            'number' => $r->number,
            'stampLabel' => $sLabel,
            'stampClass' => $sClass,
            'stampDot' => $sDot,
            'photoUrl' => route('photo', [$r, 'before']),
            'photoAlt' => 'Foto kerusakan '.$r->number,
            'description' => $r->description,
            'location' => $r->room->code.' · '.$r->room->name.' ('.$r->room->building->name.')',
            'reporter' => $r->reporter->name.' · '.$r->confirmations_count.' konfirmasi',
            'flaggedReason' => $r->flagged_reason ?: ($r->reject_reason ?: ''),
            'canStart' => $r->status === Report::MENUNGGU,
            'startUrl' => route('technician.start', $r),
            'ticketUrl' => route('technician.ticket', $r),
        ], JSON_UNESCAPED_UNICODE);
    };
@endphp
<x-layouts.technician title="Antrean Masalah Fasilitas" :active="$tab === Report::MENUNGGU ? 'antrean' : ($tab === Report::SEDANG_DIKERJAKAN ? 'dikerjakan' : ($tab === Report::SELESAI ? 'selesai' : 'ditolak'))">
    <header class="flex flex-wrap items-center justify-between gap-md">
        <div>
            <h1 class="font-headline text-headline text-on-surface">Antrean Masalah Fasilitas</h1>
            <p class="meta">Tangani kerusakan fasilitas, unggah foto bukti perbaikan, atau tutup laporan bodong secara langsung.</p>
        </div>
    </header>

    {{-- 4 KPI Wave Cards --}}
    <div class="grid grid-cols-1 gap-md sm:grid-cols-2 xl:grid-cols-4">
        <x-kpi-wave-card tone="blue" icon="assignment" badge="Antrean" label="Menunggu Ditangani" :value="$counts[Report::MENUNGGU]" unit="laporan" />
        <x-kpi-wave-card tone="amber" icon="handyman" badge="Aktif" label="Sedang Dikerjakan" :value="$counts[Report::SEDANG_DIKERJAKAN]" unit="tiket" />
        <x-kpi-wave-card tone="green" icon="check_circle" badge="Hari Ini" label="Selesai Diperbaiki" :value="$counts[Report::SELESAI]" unit="selesai" />
        <x-kpi-wave-card tone="red" icon="cancel" badge="Bodong" label="Ditutup Tidak Valid" :value="$counts[Report::DITOLAK]" unit="ditolak" />
    </div>

    {{-- Alert Banner Prioritas Mendesak --}}
    @if ($urgentList->isNotEmpty())
        @php($topUrgent = $urgentList->first())
        <div class="alert-banner flex flex-wrap items-center justify-between gap-md" role="region" aria-label="Laporan Prioritas Mendesak">
            <div class="flex flex-col gap-[2px]">
                <span class="font-label text-[14px] font-bold">
                    Prioritas Mendesak ({{ $urgentList->count() }} tiket): #{{ $topUrgent->number }} · {{ $topUrgent->room->code }} ({{ $topUrgent->room->name }})
                </span>
                <span class="text-[13px] opacity-90">
                    {{ $topUrgent->description }} · {{ $topUrgent->confirmations_count }} konfirmasi pelapor
                </span>
            </div>
            <a href="{{ route('technician.ticket', $topUrgent) }}" class="btn-danger btn-sm w-full sm:w-auto mt-xs sm:mt-0 shrink-0">Tangani Sekarang</a>
        </div>
    @endif

    {{-- Tabs & Filter Bar --}}
    <section class="flex flex-col gap-md">
        <div class="flex overflow-x-auto no-scrollbar border-b border-outline-variant" role="tablist">
            @foreach ($tabs as $key => [$label, $count])
                <a href="{{ route('technician.queue', array_merge($filters, ['tab' => $key])) }}" role="tab"
                   aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                   @class(['tab', 'tab-active' => $tab === $key])>
                    <span>{{ $label }}</span>
                    <span class="floating-pill py-0 px-sm text-[11px] font-code">{{ $count }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('technician.queue') }}" class="card grid gap-md p-md sm:grid-cols-2 lg:grid-cols-[1fr_160px_160px_150px_auto]">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="relative sm:col-span-2 lg:col-span-1">
                <label for="tech-q" class="sr-only">Cari laporan</label>
                <x-icon name="search" class="pointer-events-none absolute left-md top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant" />
                <input id="tech-q" type="search" name="q" value="{{ $search }}" placeholder="Cari nomor LP, ruangan, deskripsi..." class="input py-[8px] pl-[38px] text-[13px]">
            </div>
            <select name="gedung" aria-label="Filter gedung" class="input py-[8px] text-[13px]">
                <option value="">Semua Gedung</option>
                @foreach ($buildings as $b)
                    <option value="{{ $b->id }}" @selected($building === $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
            <select name="kategori" aria-label="Filter kategori" class="input py-[8px] text-[13px]">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $k => $cat)
                    <option value="{{ $k }}" @selected($category === $k)>{{ $cat['label'] }}</option>
                @endforeach
            </select>
            <select name="prioritas" aria-label="Filter prioritas" class="input py-[8px] text-[13px]">
                <option value="">Semua Prioritas</option>
                <option value="mendesak" @selected($priority === 'mendesak')>Mendesak</option>
                <option value="normal" @selected($priority === 'normal')>Normal</option>
            </select>
            <div class="flex gap-sm sm:col-span-2 lg:col-span-1">
                <button type="submit" class="btn-secondary btn-sm flex-1 lg:flex-none">Filter</button>
                @if ($filters)
                    <a href="{{ route('technician.queue', ['tab' => $tab]) }}" class="btn-ghost btn-sm">Reset</a>
                @endif
            </div>
        </form>
    </section>

    {{-- Tabel Antrean + Panel Pratinjau Kanan --}}
    <div class="grid items-start gap-lg xl:grid-cols-[1fr_340px]">
        <div class="flex flex-col gap-md">
            @if ($urgentList->isNotEmpty())
                <div class="card overflow-hidden border-accent/40">
                    <div class="border-b border-outline-variant bg-accent-container/60 px-lg py-sm font-label text-[12px] font-bold text-on-accent-container">
                        PRIORITAS MENDESAK (SEMATAN TERATAS)
                    </div>
                    <table class="table-stack w-full border-collapse">
                        <tbody class="divide-y divide-outline-variant">
                            @foreach ($urgentList as $r)
                                <tr data-queue-row @class(['hover:bg-surface-hover', 'bg-primary-container/60' => $selected?->id === $r->id])>
                                    <td class="td td-main font-code text-code-sm font-semibold">
                                        <a href="{{ route('technician.ticket', $r) }}" data-queue-select data-preview='@json(json_decode($previewJson($r)))' class="text-primary hover:underline">#{{ $r->number }}</a>
                                    </td>
                                    <td class="td font-code text-code-sm" data-label="Ruangan">{{ $r->room->code }}</td>
                                    <td class="td" data-label="Masalah">{{ $r->description }}</td>
                                    <td class="td" data-label="Status"><x-stamp status="mendesak" /></td>
                                    <td class="td text-right" data-label="Aksi"><a href="{{ route('technician.ticket', $r) }}" class="link">Buka</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <section class="card overflow-x-auto" aria-label="Daftar laporan teknisi">
                @if ($rows->isEmpty() && $urgentList->isEmpty())
                    <div class="px-lg py-3xl text-center">
                        <p class="font-title text-title">Tidak ada laporan pada tab ini</p>
                        <p class="meta mt-xs">Pilih tab lain atau ubah filter pencarian di atas.</p>
                    </div>
                @elseif ($rows->isNotEmpty())
                    <table class="table-stack w-full border-collapse">
                        <thead>
                            <tr class="border-b border-outline-variant">
                                <th class="th" scope="col">Nomor</th>
                                <th class="th" scope="col">Ruangan</th>
                                <th class="th" scope="col">Masalah</th>
                                <th class="th" scope="col">Konfirmasi</th>
                                <th class="th" scope="col">Status</th>
                                <th class="th text-right" scope="col">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @foreach ($rows as $r)
                                <tr data-queue-row @class(['hover:bg-surface-hover', 'bg-primary-container/60' => $selected?->id === $r->id])>
                                    <td class="td td-main font-code text-code-sm font-semibold">
                                        <a href="{{ route('technician.ticket', $r) }}" data-queue-select data-preview='@json(json_decode($previewJson($r)))' class="text-primary hover:underline">#{{ $r->number }}</a>
                                    </td>
                                    <td class="td font-code text-code-sm" data-label="Ruangan">{{ $r->room->code }}</td>
                                    <td class="td max-w-[280px]" data-label="Masalah">
                                        <span class="block font-medium text-on-surface">{{ $r->description }}</span>
                                        <span class="meta">{{ $r->categoryShort() }} · {{ Format::time($r->created_at) }}</span>
                                    </td>
                                    <td class="td font-code text-code-sm" data-label="Konfirmasi">{{ $r->confirmations_count }}</td>
                                    <td class="td" data-label="Status"><x-stamp :status="$r->stamp()" /></td>
                                    <td class="td text-right" data-label="Aksi"><a href="{{ route('technician.ticket', $r) }}" class="btn-secondary btn-sm">Detail</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
            {{ $rows->links() }}
        </div>

        {{-- Pratinjau Samping Kanan (Desktop XL) --}}
        <aside id="queue-preview" class="card sticky top-[84px] hidden flex-col gap-md p-lg xl:flex" aria-label="Pratinjau laporan terpilih">
            @if ($selected)
                <div class="flex items-center justify-between gap-sm">
                    <span class="font-code text-code-sm font-bold text-primary" data-preview-number>#{{ $selected->number }}</span>
                    <span data-preview-stamp class="inline-flex items-center gap-[6px] rounded-full bg-primary-container px-sm py-[3px] font-label text-[12px] font-medium text-on-primary-container">
                        <span data-preview-stamp-dot class="h-[7px] w-[7px] rounded-full bg-primary"></span>
                        <span data-preview-stamp-label>{{ ucfirst(str_replace('_', ' ', $selected->stamp())) }}</span>
                    </span>
                </div>
                <img data-preview-photo src="{{ route('photo', [$selected, 'before']) }}" alt="Foto laporan {{ $selected->number }}" class="aspect-[4/3] w-full rounded-xl border border-outline-variant object-cover">
                <div class="flex flex-col gap-xs">
                    <h2 data-preview-description class="card-title text-[16px]">{{ $selected->description }}</h2>
                    <p data-preview-location class="meta">{{ $selected->room->code }} · {{ $selected->room->name }} ({{ $selected->room->building->name }})</p>
                    <p data-preview-reporter class="meta">{{ $selected->reporter->name }} · {{ $selected->confirmations_count }} konfirmasi</p>
                    <p data-preview-flagged @if (! $selected->flagged_reason && ! $selected->reject_reason) hidden @endif class="alert-banner py-xs text-[12px]">
                        {{ $selected->flagged_reason ?: $selected->reject_reason }}
                    </p>
                </div>
                <form data-preview-start-form method="POST" action="{{ route('technician.start', $selected) }}" class="mt-xs" @if ($selected->status !== Report::MENUNGGU) hidden @endif>
                    @csrf
                    <button type="submit" class="btn-primary w-full">Mulai Kerjakan</button>
                </form>
                <a data-preview-ticket-link href="{{ route('technician.ticket', $selected) }}" class="btn-secondary mt-xs w-full">Buka Detail &amp; Tindakan</a>
            @else
                <p class="meta py-xl text-center">Pilih salah satu laporan di tabel untuk melihat pratinjau cepat.</p>
            @endif
        </aside>
    </div>

    <x-slot:after>
        <dialog id="queue-preview-dialog" class="dialog p-xl" aria-label="Pratinjau laporan">
            <div class="flex flex-col gap-md">
                <div class="flex items-center justify-between gap-sm">
                    <span class="font-code text-code-sm font-bold text-primary" data-preview-number></span>
                    <button type="button" class="btn-icon" data-dialog-close aria-label="Tutup"><x-icon name="close" /></button>
                </div>
                <img data-preview-photo src="" alt="" class="aspect-[4/3] w-full rounded-xl border border-outline-variant object-cover">
                <h2 data-preview-description class="card-title"></h2>
                <p data-preview-location class="meta"></p>
                <p data-preview-reporter class="meta"></p>
                <p data-preview-flagged hidden class="alert-banner py-xs text-[12px]"></p>
                <div class="mt-xs flex gap-sm">
                    <form data-preview-start-form method="POST" action="" class="flex-1">
                        @csrf
                        <button type="submit" class="btn-primary w-full">Mulai Kerjakan</button>
                    </form>
                    <a data-preview-ticket-link href="" class="btn-secondary flex-1">Buka Detail</a>
                </div>
            </div>
        </dialog>
    </x-slot:after>
</x-layouts.technician>
