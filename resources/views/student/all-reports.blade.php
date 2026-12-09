@php
    use App\Models\Report;
    $statusOptions = [
        null => ['Semua', $counts['semua']],
        Report::MENUNGGU => ['Menunggu', $counts[Report::MENUNGGU]],
        Report::SEDANG_DIKERJAKAN => ['Dikerjakan', $counts[Report::SEDANG_DIKERJAKAN]],
        Report::SELESAI => ['Selesai', $counts[Report::SELESAI]],
    ];
@endphp
<x-layouts.mobile title="Semua Laporan Kampus" nav="semua" wide flush-top>
    <x-slot:hero>
        <section class="mx-header pb-lg pt-lg" aria-label="Pencarian laporan kampus">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto flex max-w-[1280px] flex-col gap-md px-lg md:px-xl">
                <div class="flex flex-wrap items-start justify-between gap-sm">
                    <div class="min-w-0">
                        <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Semua Laporan Kampus</h1>
                        <p class="mt-[2px] font-caption text-[13px] text-white/80">Daftar transparan laporan fasilitas lintas gedung dan ruangan</p>
                    </div>
                    <button type="button" data-dialog-open="export-reports-dialog" class="btn-brand-ghost btn-sm shrink-0">
                        <x-icon name="download" class="h-4 w-4" /> Unduh Rekap
                    </button>
                </div>

                <form method="GET" action="{{ route('reports.index') }}" class="flex items-center gap-xs rounded-xl bg-surface p-xs pl-md text-on-surface shadow-md">
                    @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                    @if ($building)<input type="hidden" name="gedung" value="{{ $building }}">@endif
                    @if ($category)<input type="hidden" name="kategori" value="{{ $category }}">@endif
                    @if ($priority)<input type="hidden" name="prioritas" value="{{ $priority }}">@endif
                    <label for="search-all" class="sr-only">Cari laporan</label>
                    <x-icon name="search" class="h-5 w-5 shrink-0 text-on-surface-variant" />
                    <input id="search-all" type="search" name="q" value="{{ $search }}" placeholder="Cari ruangan, gedung, atau deskripsi..."
                           class="min-h-[40px] min-w-0 flex-1 border-0 bg-transparent px-xs py-xs font-body text-[14px] text-on-surface placeholder:text-on-surface-variant/80 focus:outline-none focus:ring-0">
                    <button type="submit" class="btn-primary btn-sm shrink-0 rounded-lg">Cari</button>
                </form>
            </div>
        </section>
    </x-slot:hero>

    {{-- Chip Filter Status Horizontal ala Motorku X --}}
    <div class="no-scrollbar flex gap-sm overflow-x-auto pb-xs" role="group" aria-label="Filter status laporan">
        @foreach ($statusOptions as $key => [$label, $count])
            @php($activeChip = $status === $key)
            <a href="{{ route('reports.index', array_filter(['q' => $search ?: null, 'gedung' => $building, 'kategori' => $category, 'prioritas' => $priority, 'status' => $key])) }}"
               @class(['mx-pill', 'mx-pill-active' => $activeChip])>
                <span>{{ $label }}</span>
                <span class="font-code text-[11px] opacity-80">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    {{-- Filter Lanjutan (Gedung, Kategori, Prioritas) --}}
    <form method="GET" action="{{ route('reports.index') }}" class="mx-card grid gap-sm p-md sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
        @if ($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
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
        <div class="flex items-center gap-sm sm:col-span-2 lg:col-span-1">
            <button type="submit" class="btn-secondary btn-sm flex-1 lg:flex-none">Terapkan</button>
            @if ($search !== '' || $building || $category || $status || $priority)
                <a href="{{ route('reports.index') }}" class="btn-ghost btn-sm">Reset Filter</a>
            @endif
        </div>
    </form>

    @if ($reports->isEmpty())
        <div class="mx-card flex flex-col items-center gap-md px-lg py-2xl text-center">
            <span class="flex h-20 w-20 items-center justify-center rounded-full bg-surface-inset text-on-surface-variant/60" aria-hidden="true">
                <x-icon name="assignment" class="h-10 w-10" />
            </span>
            <div class="flex flex-col gap-xs">
                <p class="font-title text-title text-on-surface">Tidak ada laporan ditemukan</p>
                <p class="meta max-w-[42ch]">Ubah filter pencarian atau pindai QR ruangan untuk membuat laporan baru.</p>
            </div>
            @if ($search !== '' || $building || $category || $status || $priority)
                <a href="{{ route('reports.index') }}" class="mx-cta mt-xs w-full max-w-[280px]">Reset Pencarian</a>
            @else
                <a href="{{ route('report.direct.create') }}" class="mx-cta mt-xs w-full max-w-[280px]">Buat Laporan Baru</a>
            @endif
        </div>
    @else
        <div class="flex flex-col gap-sm">
            @foreach ($reports as $report)
                <x-timeline-report-card :report="$report" />
            @endforeach
        </div>
        <div class="pt-sm">
            {{ $reports->links() }}
        </div>
    @endif
</x-layouts.mobile>
