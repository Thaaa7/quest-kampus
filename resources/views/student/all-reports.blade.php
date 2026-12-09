@php
    use App\Models\Report;
    $statusOptions = [
        null => ['Semua', $counts['semua']],
        Report::MENUNGGU => ['Menunggu', $counts[Report::MENUNGGU]],
        Report::SEDANG_DIKERJAKAN => ['Dikerjakan', $counts[Report::SEDANG_DIKERJAKAN]],
        Report::SELESAI => ['Selesai', $counts[Report::SELESAI]],
    ];
@endphp
<x-layouts.mobile title="Semua Laporan Kampus" heading="Semua Laporan Kampus" subtitle="Daftar transparan laporan fasilitas lintas gedung dan ruangan" nav="semua" wide>
    {{-- Pencarian & Filter --}}
    <form method="GET" action="{{ route('reports.index') }}" class="card flex flex-col gap-md p-lg">
        @if ($status)
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <div class="grid gap-md sm:grid-cols-2 lg:grid-cols-[1fr_160px_160px_150px_auto]">
            <div class="relative sm:col-span-2 lg:col-span-1">
                <label for="search-all" class="sr-only">Cari laporan</label>
                <x-icon name="search" class="pointer-events-none absolute left-md top-1/2 h-5 w-5 -translate-y-1/2 text-on-surface-variant" />
                <input id="search-all" type="search" name="q" value="{{ $search }}" placeholder="Cari ruangan, gedung, atau deskripsi kerusakan..." class="input pl-[42px]">
            </div>
            <select name="gedung" aria-label="Filter gedung" class="input">
                <option value="">Semua Gedung</option>
                @foreach ($buildings as $b)
                    <option value="{{ $b->id }}" @selected($building === $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
            <select name="kategori" aria-label="Filter kategori" class="input">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $k => $cat)
                    <option value="{{ $k }}" @selected($category === $k)>{{ $cat['label'] }}</option>
                @endforeach
            </select>
            <select name="prioritas" aria-label="Filter prioritas" class="input">
                <option value="">Semua Prioritas</option>
                <option value="mendesak" @selected($priority === 'mendesak')>Mendesak</option>
                <option value="normal" @selected($priority === 'normal')>Normal</option>
            </select>
            <button type="submit" class="btn-primary w-full lg:w-auto">Terapkan</button>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-md pt-xs">
            <div class="flex flex-wrap gap-sm" role="group" aria-label="Filter status laporan">
                @foreach ($statusOptions as $key => [$label, $count])
                    @php($activeChip = $status === $key)
                    <a href="{{ route('reports.index', array_filter(['q' => $search ?: null, 'gedung' => $building, 'kategori' => $category, 'prioritas' => $priority, 'status' => $key])) }}"
                       @class(['chip', 'chip-active' => $activeChip])>
                        <span>{{ $label }}</span>
                        <span class="font-code text-[11px] opacity-80">{{ $count }}</span>
                    </a>
                @endforeach
            </div>
            @if ($search !== '' || $building || $category || $status || $priority)
                <a href="{{ route('reports.index') }}" class="btn-ghost btn-sm">Reset Filter</a>
            @endif
        </div>
    </form>

    @if ($reports->isEmpty())
        <div class="panel flex flex-col items-center gap-sm px-lg py-3xl text-center">
            <x-icon name="assignment" class="h-10 w-10 text-on-surface-variant" />
            <p class="font-title text-title">Tidak ada laporan ditemukan</p>
            <p class="meta">Ubah filter pencarian atau pindai QR ruangan untuk membuat laporan baru.</p>
        </div>
    @else
        <div class="flex flex-col gap-md">
            @foreach ($reports as $report)
                <x-timeline-report-card :report="$report" />
            @endforeach
        </div>
        <div class="pt-sm">
            {{ $reports->links() }}
        </div>
    @endif
</x-layouts.mobile>
