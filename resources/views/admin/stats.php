<?php
    use App\Support\Format;

    $maxWeek = max(1, ...array_column($weeks, 'masuk'), ...array_column($weeks, 'selesai'));
    $maxCat = max(1, ...array_column($categories, 'total'));

    // Hitung koordinat SVG chart 8 minggu (viewBox 640x210).
    $wCount = max(1, count($weeks));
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
?>
<?php component_open('layouts.admin', ['title' => 'Statistik Operasional', 'active' => 'stats', 'flush-top' => true]); ?>
    <?php slot('hero'); ?>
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
                        <?php foreach ($periods as $pDays => $pLabel): ?>
                            <?php $isPeriod = $days === $pDays; ?>
                            <a href="<?= e(route('admin.stats', ['periode' => $pDays])) ?>"
                               class="<?= cls([
                                   'inline-flex min-h-[38px] shrink-0 items-center rounded-full px-md py-xs font-label text-[13px] transition-colors',
                                   'bg-white font-semibold text-[#1D4ED8] shadow-sm dark:bg-primary dark:text-on-primary' => $isPeriod,
                                   'bg-white/15 font-medium text-white hover:bg-white/25' => ! $isPeriod,
                               ]) ?>"><?= e($pLabel) ?></a>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" data-dialog-open="export-reports-dialog" class="btn-brand-ghost btn-sm shrink-0">
                        <?= icon('download', false, 'h-4 w-4') ?> Unduh Rekap
                    </button>
                </div>
            </div>
        </section>
    <?php endslot(); ?>

    
    <div class="grid grid-cols-2 gap-sm sm:gap-md xl:grid-cols-4">
        <?= component('kpi-wave-card', ['tone' => 'blue', 'icon' => 'assignment', 'badge' => 'Terbuka', 'label' => 'Laporan Terbuka', 'value' => $kpi['open'], 'unit' => 'tiket']) ?>
        <?= component('kpi-wave-card', ['tone' => 'red', 'icon' => 'error', 'badge' => 'Prioritas', 'label' => 'Prioritas Mendesak', 'value' => $kpi['urgent'], 'unit' => 'kasus']) ?>
        <?= component('kpi-wave-card', ['tone' => 'green', 'icon' => 'check_circle', 'badge' => $days.' hari', 'label' => 'Laporan Selesai', 'value' => $kpi['resolved'], 'unit' => 'selesai']) ?>
        <?= component('kpi-wave-card', ['tone' => 'amber', 'icon' => 'schedule', 'badge' => $kpi['rejected'].' bodong', 'label' => 'Median Perbaikan', 'value' => $kpi['median_seconds'] ? Format::duration($kpi['median_seconds']) : '-']) ?>
    </div>

    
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
                    <?php foreach ([40, 85, 130, 175] as $gy): ?>
                        <line x1="36" y1="<?= e($gy) ?>" x2="610" y2="<?= e($gy) ?>" stroke="rgb(var(--c-border-subtle))" stroke-dasharray="4 4" />
                    <?php endforeach; ?>
                    <text x="24" y="44" text-anchor="end" fill="rgb(var(--c-text-secondary))" font-size="10.5" font-family="'Plus Jakarta Sans', system-ui, sans-serif"><?= e($maxWeek) ?></text>
                    <text x="24" y="111" text-anchor="end" fill="rgb(var(--c-text-secondary))" font-size="10.5" font-family="'Plus Jakarta Sans', system-ui, sans-serif"><?= e((int) round($maxWeek / 2)) ?></text>
                    <text x="24" y="179" text-anchor="end" fill="rgb(var(--c-text-secondary))" font-size="10.5" font-family="'Plus Jakarta Sans', system-ui, sans-serif">0</text>
                    <?php if ($masukArea): ?>
                        <path d="<?= e($masukArea) ?>" fill="url(#gradMasuk)" />
                        <path d="<?= e($masukLine) ?>" fill="none" stroke="rgb(var(--c-primary))" stroke-width="2.5" stroke-linecap="round" />
                    <?php endif; ?>
                    <?php if ($selesaiArea): ?>
                        <path d="<?= e($selesaiArea) ?>" fill="url(#gradSelesai)" />
                        <path d="<?= e($selesaiLine) ?>" fill="none" stroke="rgb(var(--c-success))" stroke-width="2.5" stroke-linecap="round" />
                    <?php endif; ?>
                    <?php foreach ($pointsMasuk as $i => [$px, $py, $val, $lbl]): ?>
                        <circle cx="<?= e($px) ?>" cy="<?= e($py) ?>" r="3.5" fill="rgb(var(--c-primary))" />
                        <circle cx="<?= e($pointsSelesai[$i][0]) ?>" cy="<?= e($pointsSelesai[$i][1]) ?>" r="3.5" fill="rgb(var(--c-success))" />
                        <text x="<?= e($px) ?>" y="198" text-anchor="middle" fill="rgb(var(--c-text-secondary))" font-size="11" font-family="'Plus Jakarta Sans', system-ui, sans-serif"><?= e($lbl) ?></text>
                    <?php endforeach; ?>
                    <?php if (isset($pointsMasuk[$peakIdx])): ?>
                        <?php [$pkX, $pkY, $pkVal] = $pointsMasuk[$peakIdx]; ?>
                        <?php $pillX = max(42, min(530, $pkX - 35)); ?>
                        <?php $pillY = max(6, $pkY - 28); ?>
                        <rect x="<?= e($pillX) ?>" y="<?= e($pillY) ?>" width="70" height="20" rx="10" fill="rgb(var(--c-primary))" />
                        <text x="<?= e($pillX + 35) ?>" y="<?= e($pillY + 13.5) ?>" text-anchor="middle" fill="rgb(var(--c-on-solid))" font-size="10.5" font-weight="700" font-family="'Plus Jakarta Sans', system-ui, sans-serif"><?= e($pkVal) ?> lap</text>
                    <?php endif; ?>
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
                            <?php foreach ($weeks as $w): ?>
                                <tr>
                                    <td class="td font-label font-medium"><?= e($w['label']) ?></td>
                                    <td class="td text-right font-code tabular-nums"><?= e($w['masuk']) ?></td>
                                    <td class="td text-right font-code tabular-nums"><?= e($w['selesai']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <section class="mx-card flex min-w-0 flex-col gap-md p-lg sm:p-xl lg:col-span-4" aria-labelledby="distribusi-kategori-judul">
            <h2 id="distribusi-kategori-judul" class="section-title">Laporan per Kategori</h2>
            <div class="flex flex-col gap-md">
                <?php foreach ($categories as $cat): ?>
                    <?php $pct = (int) round(($cat['total'] / $maxCat) * 100); ?>
                    <div class="flex flex-col gap-xs">
                        <div class="flex items-center justify-between text-[13px]">
                            <span class="font-label font-medium text-on-surface flex items-center gap-xs">
                                <?= icon($cat['icon'], false, 'h-4 w-4 text-on-surface-variant') ?> <?= e($cat['label']) ?>
                            </span>
                            <span class="font-code font-semibold text-on-surface"><?= e($cat['total']) ?></span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-surface-muted">
                            <div class="h-full rounded-full transition-all" style="width: <?= e($pct) ?>%; background-color: <?= e($cat['color']) ?>"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    
    <div class="grid gap-lg lg:grid-cols-2">
        <section class="mx-card flex min-w-0 flex-col gap-md p-lg sm:p-xl" aria-labelledby="ruangan-aktif-judul">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <h2 id="ruangan-aktif-judul" class="section-title">Ruangan dengan Laporan Aktif Terbanyak</h2>
                <a href="<?= e(route('admin.rooms')) ?>" class="link shrink-0 whitespace-nowrap text-[13px]">Kelola Ruangan</a>
            </div>
            <?php if (count($activeRooms) === 0): ?>
                <p class="panel p-lg text-center meta">Semua ruangan saat ini dalam kondisi normal (tidak ada laporan aktif).</p>
            <?php else: ?>
                <div class="divide-y divide-outline-variant">
                    <?php foreach ($activeRooms as $row): ?>
                        <div class="flex items-center justify-between gap-md py-md">
                            <div class="min-w-0">
                                <span class="font-code text-code-sm font-semibold text-primary"><?= e($row['room']->code) ?></span>
                                <p class="font-label text-label font-medium text-on-surface truncate"><?= e($row['room']->name) ?></p>
                                <p class="meta"><?= e($row['room']->building->name) ?></p>
                            </div>
                            <div class="flex shrink-0 items-center gap-sm">
                                <span class="shrink-0 whitespace-nowrap font-code text-code-sm font-bold text-on-surface"><?= e($row['open']) ?> aktif</span>
                                <?= component('stamp', ['status' => $row['urgent'] > 0 ? 'mendesak' : 'menunggu']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="mx-card flex min-w-0 flex-col gap-md p-lg sm:p-xl" aria-labelledby="durasi-gedung-judul">
            <div class="flex items-center justify-between gap-sm">
                <h2 id="durasi-gedung-judul" class="section-title">Median Durasi Perbaikan per Gedung</h2>
                <span class="meta shrink-0 whitespace-nowrap"><?= e($kpi['rooms_total']) ?> ruangan</span>
            </div>
            <?php if (count($durations) === 0): ?>
                <p class="panel p-lg text-center meta">Belum ada laporan selesai pada periode <?= e($days) ?> hari terakhir.</p>
            <?php else: ?>
                <div class="divide-y divide-outline-variant">
                    <?php foreach ($durations as $row): ?>
                        <div class="flex items-center justify-between gap-md py-md">
                            <div class="min-w-0">
                                <p class="font-label text-label font-semibold text-on-surface"><?= e($row['building']->name) ?></p>
                                <p class="meta"><?= e($row['count']) ?> laporan diselesaikan</p>
                            </div>
                            <span class="pill-muted font-code"><?= e(Format::duration($row['median'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php component_close(); ?>
