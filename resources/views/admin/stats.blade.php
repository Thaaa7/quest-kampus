@php
    use App\Support\Format;

    $maxWeek = max(1, $weeks->flatMap(fn ($w) => [$w['masuk'], $w['selesai']])->max() ?? 1);
    $maxCat = max(1, $categories->max('total') ?? 1);

    // Hitung koordinat SVG chart 8 minggu (viewBox 640x210).
    $wCount = max(1, $weeks->count());
    $xStep = $wCount > 1 ? 580 / ($wCount - 1) : 580;
    $pointsMasuk = [];
    $pointsSelesai = [];
    $peakIdx = 0;
    $peakVal = -1;
    foreach ($weeks as $i => $w) {
        $x = round(30 + $i * $xStep, 1);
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
<x-layouts.admin title="Statistik Operasional" active="stats">
    <header class="flex flex-wrap items-center justify-between gap-md">
        <div>
            <h1 class="font-headline text-headline text-on-surface">Ringkasan & Statistik Operasional</h1>
            <p class="meta">Pantau laporan masuk, penyelesaian teknisi, dan kondisi fasilitas kampus FTK.</p>
        </div>
        <div class="flex flex-wrap items-center gap-xs" role="group" aria-label="Pilih periode waktu">
            @foreach ($periods as $pDays => $pLabel)
                <a href="{{ route('admin.stats', ['periode' => $pDays]) }}"
                   @class(['chip', 'chip-active' => $days === $pDays])>{{ $pLabel }}</a>
            @endforeach
        </div>
    </header>

    {{-- 4 KPI Wave Cards --}}
    <div class="grid grid-cols-1 gap-md sm:grid-cols-2 xl:grid-cols-4">
        <x-kpi-wave-card tone="blue" icon="assignment" badge="Terbuka" label="Laporan Terbuka" :value="$kpi['open']" unit="tiket" />
        <x-kpi-wave-card tone="red" icon="error" badge="Prioritas" label="Prioritas Mendesak" :value="$kpi['urgent']" unit="kasus" />
        <x-kpi-wave-card tone="green" icon="check_circle" :badge="$days.' hari'" label="Laporan Selesai" :value="$kpi['resolved']" unit="selesai" />
        <x-kpi-wave-card tone="amber" icon="schedule" :badge="$kpi['rejected'].' bodong'" label="Median Perbaikan" :value="$kpi['median_seconds'] ? Format::duration($kpi['median_seconds']) : '-'" />
    </div>

    {{-- Baris Grafik Area Mingguan (8 col) + Distribusi Kategori (4 col) --}}
    <div class="grid gap-lg lg:grid-cols-12">
        <section class="card flex flex-col gap-md p-lg sm:p-xl lg:col-span-8" aria-labelledby="chart-tren-judul">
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
                        <line x1="30" y1="{{ $gy }}" x2="610" y2="{{ $gy }}" stroke="rgb(var(--c-border-subtle))" stroke-dasharray="4 4" />
                    @endforeach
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
                        @php($pillX = max(40, min(530, $pkX - 35)))
                        @php($pillY = max(6, $pkY - 28))
                        <rect x="{{ $pillX }}" y="{{ $pillY }}" width="70" height="20" rx="10" fill="rgb(var(--c-primary))" />
                        <text x="{{ $pillX + 35 }}" y="{{ $pillY + 13.5 }}" text-anchor="middle" fill="rgb(var(--c-on-solid))" font-size="10.5" font-weight="700" font-family="'Plus Jakarta Sans', system-ui, sans-serif">{{ $pkVal }} lap</text>
                    @endif
                </svg>
            </div>
        </section>

        <section class="card flex flex-col gap-md p-lg sm:p-xl lg:col-span-4" aria-labelledby="distribusi-kategori-judul">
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
        <section class="card flex flex-col gap-md p-lg sm:p-xl" aria-labelledby="ruangan-aktif-judul">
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
                            <div>
                                <span class="font-code text-code-sm font-semibold text-primary">{{ $row['room']->code }}</span>
                                <p class="font-label text-label font-medium text-on-surface">{{ $row['room']->name }}</p>
                                <p class="meta">{{ $row['room']->building->name }}</p>
                            </div>
                            <div class="flex items-center gap-sm">
                                <span class="font-code text-code-sm font-bold text-on-surface">{{ $row['open'] }} aktif</span>
                                <x-stamp :status="$row['urgent'] > 0 ? 'mendesak' : 'menunggu'" />
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card flex flex-col gap-md p-lg sm:p-xl" aria-labelledby="durasi-gedung-judul">
            <div class="flex items-center justify-between gap-sm">
                <h2 id="durasi-gedung-judul" class="section-title">Median Durasi Perbaikan per Gedung</h2>
                <span class="meta">{{ $kpi['rooms_total'] }} ruangan</span>
            </div>
            @if ($durations->isEmpty())
                <p class="panel p-lg text-center meta">Belum ada laporan selesai pada periode {{ $days }} hari terakhir.</p>
            @else
                <div class="divide-y divide-outline-variant">
                    @foreach ($durations as $row)
                        <div class="flex items-center justify-between gap-md py-md">
                            <div>
                                <p class="font-label text-label font-semibold text-on-surface">{{ $row['building']->name }}</p>
                                <p class="meta">{{ $row['count'] }} laporan diselesaikan</p>
                            </div>
                            <span class="floating-pill font-code">{{ Format::duration($row['median']) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.admin>
