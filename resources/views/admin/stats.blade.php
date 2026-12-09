@php
    use App\Support\Format;

    $maxWeek = max(1, $weeks->flatMap(fn ($w) => [$w['masuk'], $w['selesai']])->max() ?? 1);
    $maxCat = max(1, $categories->max('total') ?? 1);

    // Hitung koordinat SVG chart 8 minggu (viewBox 640x210).
    $wCount = max(1, $weeks->count());
    $xStep = $wCount > 1 ? 574 / ($wCount - 1) : 574;
    $pointsMasuk = [];
    $pointsSelesai = [];
    $peakIdx = 0;
    $peakVal = -1;
    foreach ($weeks as $i => $w) {
        $x = round(36 + $i * $xStep, 1);
        $yM = round(175 - ($w['masuk'] / $maxWeek) * 135, 1);
        $yS = round(175 - ($w['selesai'] / $maxWeek) * 135, 1);
        $pointsMasuk[] = [$x, $yM, $w['masuk'], $w['label']];
        $pointsSelesai[] = [$x, $yS, $w['selesai'], $w['label']];
        if ($w['masuk'] > $peakVal) {
            $peakVal = $w['masuk'];
            $peakIdx = $i;
        }
    }
    $pathLine = function (array $pts): string {
        if (count($pts) < 2) return '';
        $d = "M {$pts[0][0]} {$pts[0][1]}";
        for ($i = 1; $i < count($pts); $i++) {
            $mx = round(($pts[$i - 1][0] + $pts[$i][0]) / 2, 1);
            $d .= " C {$mx} {$pts[$i - 1][1]}, {$mx} {$pts[$i][1]}, {$pts[$i][0]} {$pts[$i][1]}";
        }
        return $d;
    };
    $masukLine = $pathLine($pointsMasuk);
    $selesaiLine = $pathLine($pointsSelesai);
    $masukArea = $masukLine ? $masukLine." L {$pointsMasuk[count($pointsMasuk)-1][0]} 175 L {$pointsMasuk[0][0]} 175 Z" : '';
    $selesaiArea = $selesaiLine ? $selesaiLine." L {$pointsSelesai[count($pointsSelesai)-1][0]} 175 L {$pointsSelesai[0][0]} 175 Z" : '';
@endphp
<x-layouts.admin title="Statistik Operasional" active="stats" flush-top>
    <x-slot:hero>
        <section class="mx-header py-lg sm:py-xl" aria-label="Header Statistik Operasional">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto flex max-w-[1280px] flex-wrap items-center justify-between gap-md px-lg lg:px-xl">
                <div class="min-w-0">
                    <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Ringkasan &amp; Statistik Operasional</h1>
                    <p class="mt-[2px] font-caption text-[13px] text-white/80">Pantau laporan masuk, penyelesaian teknisi, dan kondisi fasilitas kampus FTK.</p>
                </div>
                <div class="flex flex-wrap items-center gap-sm">
                    <div class="flex flex-wrap items-center gap-xs" role="group" aria-label="Pilih periode waktu">
                        @foreach ($periods as $pDays => $pLabel)
                            @php($isPeriod = $days === $pDays)
                            <a href="{{ route('admin.stats', ['periode' => $pDays]) }}"
                               @class([
                                   'inline-flex min-h-[38px] shrink-0 items-center rounded-full px-md py-xs font-label text-[13px] transition-colors',
                                   'bg-white font-semibold text-[#1D4ED8] shadow-sm dark:bg-primary dark:text-on-primary' => $isPeriod,
                                   'bg-white/15 font-medium text-white hover:bg-white/25' => ! $isPeriod,
                               ])>{{ $pLabel }}</a>
                        @endforeach
                    </div>
                    <button type="button" data-dialog-open="export-reports-dialog" class="btn-brand-ghost btn-sm shrink-0">
                        <x-icon name="download" class="h-4 w-4" /> Unduh Rekap
                    </button>
                </div>
            </div>
        </section>
    </x-slot:hero>

    {{-- 4 KPI Bento Cards --}}
    <div class="grid grid-cols-2 gap-sm sm:gap-md xl:grid-cols-4">
        <x-kpi-wave-card tone="blue" icon="assignment" badge="Terbuka" label="Laporan Terbuka" :value="$kpi['open']" unit="tiket" />
        <x-kpi-wave-card tone="red" icon="error" badge="Prioritas" label="Prioritas Mendesak" :value="$kpi['urgent']" unit="kasus" />
        <x-kpi-wave-card tone="green" icon="check_circle" :badge="$days.' hari'" label="Laporan Selesai" :value="$kpi['resolved']" unit="selesai" />
        <x-kpi-wave-card tone="amber" icon="schedule" :badge="$kpi['rejected'].' bodong'" label="Median Perbaikan" :value="$kpi['median_seconds'] ? Format::duration($kpi['median_seconds']) : '-'" />
    </div>

    {{-- Baris Grafik Area Mingguan (8 col) + Distribusi Kategori (4 col) --}}
    <div class="grid gap-lg lg:grid-cols-12">
        <section class="mx-card flex min-w-0 flex-col gap-md p-lg sm:p-xl lg:col-span-8" aria-labelledby="chart-tren-judul">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <div>
                    <h2 id="chart-tren-judul" class="section-title">Tren Laporan Masuk vs Selesai (8 Minggu)</h2>
                    <p class="meta">Perbandingan jumlah laporan baru yang masuk dan laporan yang diselesaikan teknisi.</p>
                </div>
                <div class="flex items-center gap-md font-caption text-caption">
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-primary"></span> Masuk</span>
                    <span class="inline-flex items-center gap-xs"><span class="h-2.5 w-2.5 rounded-full bg-success"></span> Selesai</span>
                </div>
            </div>

            <div class="w-full overflow-x-auto">
                <svg viewBox="0 0 640 210" class="w-full min-w-[420px] h-auto" role="img" aria-label="Grafik tren mingguan laporan masuk dan selesai">
                    <defs>
                        <linearGradient id="gradMasuk" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="rgb(var(--c-primary))" stop-opacity="0.28"/>
                            <stop offset="100%" stop-color="rgb(var(--c-primary))" stop-opacity="0.01"/>
                        </linearGradient>
                        <linearGradient id="gradSelesai" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="rgb(var(--c-success))" stop-opacity="0.24"/>
                            <stop offset="100%" stop-color="rgb(var(--c-success))" stop-opacity="0.01"/>
                        </linearGradient>
                    </defs>
                    @foreach ([40, 85, 130, 175] as $gy)
                        <line x1="36" y1="{{ $gy }}" x2="610" y2="{{ $gy }}" stroke="rgb(var(--c-border-subtle))" stroke-dasharray="4 4" />
                    @endforeach
                    <text x="24" y="44" text-anchor="end" fill="rgb(var(--c-text-secondary))" font-size="10.5" font-family="'Plus Jakarta Sans', system-ui, sans-serif">{{ $maxWeek }}</text>
                    <text x="24" y="111" text-anchor="end" fill="rgb(var(--c-text-secondary))" font-size="10.5" font-family="'Plus Jakarta Sans', system-ui, sans-serif">{{ (int) round($maxWeek / 2) }}</text>
                    <text x="24" y="179" text-anchor="end" fill="rgb(var(--c-text-secondary))" font-size="10.5" font-family="'Plus Jakarta Sans', system-ui, sans-serif">0</text>
                    @if ($masukArea)
                        <path d="{{ $masukArea }}" fill="url(#gradMasuk)" />
                        <path d="{{ $masukLine }}" fill="none" stroke="rgb(var(--c-primary))" stroke-width="2.5" stroke-linecap="round" />
                    @endif
                    @if ($selesaiArea)
                        <path d="{{ $selesaiArea }}" fill="url(#gradSelesai)" />
                        <path d="{{ $selesaiLine }}" fill="none" stroke="rgb(var(--c-success))" stroke-width="2.5" stroke-linecap="round" />
                    @endif
                    @foreach ($pointsMasuk as $i => [$px, $py, $val, $lbl])
                        <circle cx="{{ $px }}" cy="{{ $py }}" r="3.5" fill="rgb(var(--c-primary))" />
                        <circle cx="{{ $pointsSelesai[$i][0] }}" cy="{{ $pointsSelesai[$i][1] }}" r="3.5" fill="rgb(var(--c-success))" />
                        <text x="{{ $px }}" y="198" text-anchor="middle" fill="rgb(var(--c-text-secondary))" font-size="11" font-family="'Plus Jakarta Sans', system-ui, sans-serif">{{ $lbl }}</text>
                    @endforeach
                    @if (isset($pointsMasuk[$peakIdx]))
                        @php([$pkX, $pkY, $pkVal] = $pointsMasuk[$peakIdx])
                        @php($pillX = max(42, min(530, $pkX - 35)))
                        @php($pillY = max(6, $pkY - 28))
                        <rect x="{{ $pillX }}" y="{{ $pillY }}" width="70" height="20" rx="10" fill="rgb(var(--c-primary))" />
                        <text x="{{ $pillX + 35 }}" y="{{ $pillY + 13.5 }}" text-anchor="middle" fill="rgb(var(--c-on-solid))" font-size="10.5" font-weight="700" font-family="'Plus Jakarta Sans', system-ui, sans-serif">{{ $pkVal }} lap</text>
                    @endif
                </svg>
            </div>

            <details class="border-t border-outline-variant pt-sm">
                <summary class="inline-flex min-h-[36px] items-center gap-xs font-label text-[13px] font-medium text-on-surface-variant hover:text-on-surface">
                    Lihat data mingguan
                </summary>
                <div class="mt-sm overflow-x-auto">
                    <table class="w-full border-collapse text-left">
                        <thead>
                            <tr class="border-b border-outline-variant">
                                <th class="th" scope="col">Minggu</th>
                                <th class="th text-right" scope="col">Masuk</th>
                                <th class="th text-right" scope="col">Selesai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant">
                            @foreach ($weeks as $w)
                                <tr>
                                    <td class="td font-label font-medium">{{ $w['label'] }}</td>
                                    <td class="td text-right font-code tabular-nums">{{ $w['masuk'] }}</td>
                                    <td class="td text-right font-code tabular-nums">{{ $w['selesai'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <section class="mx-card flex min-w-0 flex-col gap-md p-lg sm:p-xl lg:col-span-4" aria-labelledby="distribusi-kategori-judul">
            <h2 id="distribusi-kategori-judul" class="section-title">Laporan per Kategori</h2>
            <div class="flex flex-col gap-md">
                @foreach ($categories as $cat)
                    @php($pct = (int) round(($cat['total'] / $maxCat) * 100))
                    <div class="flex flex-col gap-xs">
                        <div class="flex items-center justify-between text-[13px]">
                            <span class="font-label font-medium text-on-surface flex items-center gap-xs">
                                <x-icon :name="$cat['icon']" class="h-4 w-4 text-on-surface-variant" /> {{ $cat['label'] }}
                            </span>
                            <span class="font-code font-semibold text-on-surface">{{ $cat['total'] }}</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-surface-muted">
                            <div class="h-full rounded-full transition-all" style="width: {{ $pct }}%; background-color: {{ $cat['color'] }}"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    {{-- Baris Tabel Ruangan dengan Laporan Aktif Terbanyak & Median Durasi Gedung --}}
    <div class="grid gap-lg lg:grid-cols-2">
        <section class="mx-card flex min-w-0 flex-col gap-md p-lg sm:p-xl" aria-labelledby="ruangan-aktif-judul">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <h2 id="ruangan-aktif-judul" class="section-title">Ruangan dengan Laporan Aktif Terbanyak</h2>
                <a href="{{ route('admin.rooms') }}" class="link shrink-0 whitespace-nowrap text-[13px]">Kelola Ruangan</a>
            </div>
            @if ($activeRooms->isEmpty())
                <p class="panel p-lg text-center meta">Semua ruangan saat ini dalam kondisi normal (tidak ada laporan aktif).</p>
            @else
                <div class="divide-y divide-outline-variant">
                    @foreach ($activeRooms as $row)
                        <div class="flex items-center justify-between gap-md py-md">
                            <div class="min-w-0">
                                <span class="font-code text-code-sm font-semibold text-primary">{{ $row['room']->code }}</span>
                                <p class="font-label text-label font-medium text-on-surface truncate">{{ $row['room']->name }}</p>
                                <p class="meta">{{ $row['room']->building->name }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-sm">
                                <span class="shrink-0 whitespace-nowrap font-code text-code-sm font-bold text-on-surface">{{ $row['open'] }} aktif</span>
                                <x-stamp :status="$row['urgent'] > 0 ? 'mendesak' : 'menunggu'" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="mx-card flex min-w-0 flex-col gap-md p-lg sm:p-xl" aria-labelledby="durasi-gedung-judul">
            <div class="flex items-center justify-between gap-sm">
                <h2 id="durasi-gedung-judul" class="section-title">Median Durasi Perbaikan per Gedung</h2>
                <span class="meta shrink-0 whitespace-nowrap">{{ $kpi['rooms_total'] }} ruangan</span>
            </div>
            @if ($durations->isEmpty())
                <p class="panel p-lg text-center meta">Belum ada laporan selesai pada periode {{ $days }} hari terakhir.</p>
            @else
                <div class="divide-y divide-outline-variant">
                    @foreach ($durations as $row)
                        <div class="flex items-center justify-between gap-md py-md">
                            <div class="min-w-0">
                                <p class="font-label text-label font-semibold text-on-surface">{{ $row['building']->name }}</p>
                                <p class="meta">{{ $row['count'] }} laporan diselesaikan</p>
                            </div>
                            <span class="pill-muted font-code">{{ Format::duration($row['median']) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.admin>
