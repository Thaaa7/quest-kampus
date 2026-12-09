@php
    use App\Models\Report;
    use App\Support\Format;

    $customLogo = public_path('images/logo-kampus.png');
    $hasCustomLogo = is_file($customLogo);
    $fallbackLogoSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="44" height="44" viewBox="0 0 44 44">'
        .'<rect x="2" y="2" width="40" height="40" rx="10" fill="#2563EB"/>'
        .'<text x="22" y="27" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-size="14" font-weight="700" fill="#FFFFFF">LF</text>'
        .'</svg>';
    $logoSrc = $hasCustomLogo ? $customLogo : 'data:image/svg+xml;base64,'.base64_encode($fallbackLogoSvg);
    $isStaff = (bool) $meta['is_staff'];
    $fmtDt = fn ($at): string => $at ? Format::date($at).' '.Format::time($at) : '-';
    $fmtDur = fn (?int $sec): string => $sec === null ? '-' : Format::duration($sec);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekapitulasi &amp; Rincian Laporan Fasilitas Kampus</title>
<style>
    @font-face { font-family: 'Jakarta'; font-weight: 400; src: url('{{ resource_path('fonts/PlusJakartaSans-Regular.ttf') }}') format('truetype'); }
    @font-face { font-family: 'Jakarta'; font-weight: 700; src: url('{{ resource_path('fonts/PlusJakartaSans-Bold.ttf') }}') format('truetype'); }
    @font-face { font-family: 'Mono'; font-weight: 500; src: url('{{ resource_path('fonts/IBMPlexMono-Medium.ttf') }}') format('truetype'); }
    @page { margin: 24px 24px 36px 24px; }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        font-family: 'Jakarta', 'DejaVu Sans', sans-serif;
        color: #0F172A;
        font-size: 9px;
        line-height: 1.38;
        background: #FFFFFF;
    }
    .mono { font-family: 'Mono', 'DejaVu Sans', sans-serif; }
    .muted { color: #64748B; }
    .page-break { page-break-before: always; }

    .doc-footer {
        position: fixed;
        bottom: -22px;
        left: 0;
        right: 0;
        border-top: 1px solid #E2E8F0;
        padding-top: 4px;
        font-size: 8px;
        color: #64748B;
    }

    .header-box {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid #BFDBFE;
        background: #F8FAFC;
        margin-bottom: 10px;
    }
    .header-accent {
        height: 5px;
        background: #2563EB;
    }
    .header-box td {
        padding: 10px 12px;
        vertical-align: top;
    }
    .logo-img {
        width: 38px;
        height: 38px;
        vertical-align: middle;
    }
    .brand-title {
        font-size: 14px;
        font-weight: 700;
        color: #0F172A;
        margin: 0 0 2px;
    }
    .brand-sub {
        font-size: 9px;
        color: #475569;
        margin: 0;
    }
    .meta-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
    }
    .meta-table td {
        padding: 2px 4px;
        font-size: 8.5px;
        border: none;
    }

    .sec-title {
        margin: 12px 0 5px;
        padding: 4px 8px;
        background: #EFF6FF;
        border-left: 4px solid #2563EB;
        font-size: 10.5px;
        font-weight: 700;
        color: #1E3A8A;
    }
    .sec-sub {
        margin: 0 0 6px;
        font-size: 8.5px;
        color: #475569;
    }

    .kpi-grid {
        width: 100%;
        border-collapse: separate;
        border-spacing: 6px 0;
        margin: 0 -6px 8px;
    }
    .kpi-card {
        width: 20%;
        border: 1px solid #CBD5E1;
        background: #FFFFFF;
        padding: 7px 9px;
        vertical-align: top;
    }
    .kpi-label {
        font-size: 8px;
        color: #64748B;
        font-weight: 700;
        text-transform: uppercase;
    }
    .kpi-val {
        font-size: 16px;
        font-weight: 700;
        color: #0F172A;
        margin: 2px 0 1px;
    }
    .kpi-note {
        font-size: 8px;
        color: #475569;
    }

    .two-col {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
    }
    .two-col > tbody > tr > td {
        vertical-align: top;
        padding: 0;
    }
    .two-col > tbody > tr > td.left-col {
        width: 50%;
        padding-right: 6px;
    }
    .two-col > tbody > tr > td.right-col {
        width: 50%;
        padding-left: 6px;
    }

    table.data {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 8px;
    }
    table.data thead { display: table-header-group; }
    table.data tr { page-break-inside: avoid; }
    table.data th {
        background: #1E293B;
        color: #FFFFFF;
        font-weight: 700;
        font-size: 8px;
        text-align: left;
        padding: 5px 6px;
        border: 1px solid #1E293B;
    }
    table.data th.num, table.data td.num { text-align: right; }
    table.data th.ctr, table.data td.ctr { text-align: center; }
    table.data td {
        padding: 4px 6px;
        border: 1px solid #E2E8F0;
        vertical-align: top;
        font-size: 8.5px;
    }
    table.data tbody tr:nth-child(even) td {
        background: #F8FAFC;
    }

    .badge {
        display: inline-block;
        padding: 1px 5px;
        border-radius: 3px;
        font-size: 7.5px;
        font-weight: 700;
        white-space: nowrap;
    }
    .b-red { background: #FEE2E2; color: #B91C1C; border: 1px solid #FECACA; }
    .b-amber { background: #FEF3C7; color: #B45309; border: 1px solid #FDE68A; }
    .b-blue { background: #DBEAFE; color: #1D4ED8; border: 1px solid #BFDBFE; }
    .b-green { background: #DCFCE7; color: #15803D; border: 1px solid #BBF7D0; }
    .b-gray { background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; }

    .empty-box {
        padding: 10px 12px;
        border: 1px dashed #CBD5E1;
        background: #F8FAFC;
        color: #475569;
        font-size: 8.5px;
        margin-bottom: 8px;
    }
</style>
</head>
<body>
<div class="doc-footer">
    Lapor Fasilitas Kampus · Rekapitulasi &amp; Rincian Laporan · Dicetak {{ $fmtDt($meta['generated_at']) }} ({{ $meta['generated_by_role'] }}: {{ $meta['generated_by_name'] }})
</div>

<div class="header-accent"></div>
<table class="header-box">
    <tr>
        <td style="width: 58%;">
            <table style="border-collapse: collapse;">
                <tr>
                    <td style="padding: 0 10px 0 0; border: none;"><img src="{{ $logoSrc }}" alt="Logo" class="logo-img"></td>
                    <td style="padding: 0; border: none;">
                        <p class="brand-title">Rekapitulasi &amp; Rincian Laporan Fasilitas Kampus</p>
                        <p class="brand-sub">Layanan Pemeliharaan Sarana Prasarana FTK Undiksha · Dokumen Ringkasan Kondisi, SLA &amp; Daftar Tiket Lengkap</p>
                    </td>
                </tr>
            </table>
        </td>
        <td style="width: 42%; border-left: 1px solid #CBD5E1;">
            <table class="meta-table">
                <tr>
                    <td class="muted" style="width: 34%;">Tanggal Cetak</td>
                    <td><strong>{{ $fmtDt($meta['generated_at']) }}</strong></td>
                </tr>
                <tr>
                    <td class="muted">Diunduh Oleh</td>
                    <td><strong>{{ $meta['generated_by_name'] }}</strong> ({{ $meta['generated_by_role'] }})</td>
                </tr>
                <tr>
                    <td class="muted">Periode &amp; Cakupan</td>
                    <td>{{ $meta['period_label'] }} · {{ $meta['scope_label'] }}</td>
                </tr>
                <tr>
                    <td class="muted">Filter Lokasi/Kat.</td>
                    <td>{{ $meta['building_label'] }} · {{ $meta['category_label'] }}</td>
                </tr>
            </table>
        </td>
    </tr>
</table>

<div class="sec-title">1. Ringkasan Eksekutif &amp; Kinerja Penyelesaian</div>
<table class="kpi-grid">
    <tr>
        <td class="kpi-card" style="border-top: 3px solid #2563EB;">
            <div class="kpi-label">Total Laporan Tercatat</div>
            <div class="kpi-val">{{ Format::number($summary['total']) }}</div>
            <div class="kpi-note">{{ Format::number($summary['valid_total']) }} valid · {{ Format::number($summary['total_confirmations']) }} dukungan</div>
        </td>
        <td class="kpi-card" style="border-top: 3px solid #D97706;">
            <div class="kpi-label">Belum Diperbaiki</div>
            <div class="kpi-val" style="color: #B45309;">{{ Format::number($summary['unfixed_total']) }}</div>
            <div class="kpi-note">{{ Format::number($summary['waiting']) }} menunggu · {{ Format::number($summary['in_progress']) }} dikerjakan</div>
        </td>
        <td class="kpi-card" style="border-top: 3px solid #DC2626;">
            <div class="kpi-label">Prioritas Mendesak Aktif</div>
            <div class="kpi-val" style="color: #B91C1C;">{{ Format::number($summary['urgent_open']) }}</div>
            <div class="kpi-note">{{ Format::number($summary['rooms_affected']) }} dari {{ Format::number($summary['rooms_total']) }} ruangan terdampak</div>
        </td>
        <td class="kpi-card" style="border-top: 3px solid #16A34A;">
            <div class="kpi-label">Sudah Diperbaiki</div>
            <div class="kpi-val" style="color: #15803D;">{{ Format::number($summary['fixed_total']) }}</div>
            <div class="kpi-note">Tingkat penyelesaian {{ number_format($summary['completion_rate'], 1, ',', '.') }}%</div>
        </td>
        @if ($isStaff)
            <td class="kpi-card" style="border-top: 3px solid #64748B;">
                <div class="kpi-label">Ditolak / Tidak Valid</div>
                <div class="kpi-val" style="color: #475569;">{{ Format::number($summary['rejected_total']) }}</div>
                <div class="kpi-note">Rasio laporan valid {{ number_format($summary['validity_rate'], 1, ',', '.') }}%</div>
            </td>
        @else
            <td class="kpi-card" style="border-top: 3px solid #0284C7;">
                <div class="kpi-label">Median Durasi Perbaikan</div>
                <div class="kpi-val" style="font-size: 13px;">{{ $fmtDur($summary['median_resolve_seconds']) }}</div>
                <div class="kpi-note">Respon rata-rata {{ $fmtDur($summary['avg_response_seconds']) }}</div>
            </td>
        @endif
    </tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th>Metrik Waktu &amp; Kualitas Penanganan (SLA)</th>
            <th>Nilai</th>
            <th>Metrik Kondisi &amp; Aktivitas Lapangan</th>
            <th>Nilai</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Median durasi perbaikan (lapor hingga selesai)</td>
            <td><strong>{{ $fmtDur($summary['median_resolve_seconds']) }}</strong></td>
            <td>Ruangan terdampak masalah aktif saat ini</td>
            <td><strong>{{ Format::number($summary['rooms_affected']) }}</strong> dari {{ Format::number($summary['rooms_total']) }} ruangan</td>
        </tr>
        <tr>
            <td>Rata-rata durasi perbaikan (selesai)</td>
            <td>{{ $fmtDur($summary['avg_resolve_seconds']) }}</td>
            <td>Kasus mendesak yang sudah berhasil diselesaikan</td>
            <td>{{ Format::number($summary['fixed_was_urgent']) }} laporan</td>
        </tr>
        <tr>
            <td>Perbaikan tercepat / terlama</td>
            <td>{{ $fmtDur($summary['fastest_resolve_seconds']) }} / {{ $fmtDur($summary['slowest_resolve_seconds']) }}</td>
            <td>Usia laporan terbuka paling lama menunggu</td>
            <td>{{ $fmtDur($summary['oldest_open_seconds']) }}</td>
        </tr>
        <tr>
            <td>Rata-rata waktu respon teknisi (lapor hingga mulai dikerjakan)</td>
            <td>{{ $fmtDur($summary['avg_response_seconds']) }}</td>
            <td>Total konfirmasi pelapor pada laporan dalam cakupan</td>
            <td>{{ Format::number($summary['total_confirmations']) }} konfirmasi</td>
        </tr>
    </tbody>
</table>

<table class="two-col">
    <tbody>
        <tr>
            <td class="left-col">
                <div class="sec-title">2. Rekapitulasi per Gedung</div>
                <table class="data">
                    <thead>
                        <tr>
                            <th>Gedung</th>
                            <th class="num">Ruang</th>
                            <th class="num">Total</th>
                            <th class="num">Belum</th>
                            <th class="num">Mendesak</th>
                            <th class="num">Selesai</th>
                            @if ($isStaff)<th class="num">Ditolak</th>@endif
                            <th class="num">% Selesai</th>
                            <th>Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($by_building as $row)
                            @php
                                $bBadge = match ($row['condition_label']) {
                                    'Mendesak' => 'b-red',
                                    'Ada Laporan Aktif' => 'b-amber',
                                    default => 'b-green',
                                };
                            @endphp
                            <tr>
                                <td><strong>{{ $row['building']->name }}</strong> <span class="mono muted">({{ $row['building']->code }})</span></td>
                                <td class="num">{{ $row['rooms_count'] }}</td>
                                <td class="num">{{ $row['total'] }}</td>
                                <td class="num">{{ $row['unfixed'] }}</td>
                                <td class="num">{{ $row['urgent_open'] }}</td>
                                <td class="num">{{ $row['fixed'] }}</td>
                                @if ($isStaff)<td class="num">{{ $row['rejected'] }}</td>@endif
                                <td class="num">{{ number_format($row['completion_rate'], 1, ',', '.') }}%</td>
                                <td><span class="badge {{ $bBadge }}">{{ $row['condition_label'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $isStaff ? 9 : 8 }}" class="ctr muted">Tidak ada data gedung.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </td>
            <td class="right-col">
                <div class="sec-title">3. Rekapitulasi per Kategori Kerusakan</div>
                <table class="data">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            <th class="num">Total</th>
                            <th class="num">Porsi</th>
                            <th class="num">Belum</th>
                            <th class="num">Mendesak</th>
                            <th class="num">Selesai</th>
                            @if ($isStaff)<th class="num">Ditolak</th>@endif
                            <th>Median Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($by_category as $cat)
                            <tr>
                                <td><strong>{{ $cat['label'] }}</strong></td>
                                <td class="num">{{ $cat['total'] }}</td>
                                <td class="num">{{ number_format($cat['share_pct'], 1, ',', '.') }}%</td>
                                <td class="num">{{ $cat['unfixed'] }}</td>
                                <td class="num">{{ $cat['urgent_open'] }}</td>
                                <td class="num">{{ $cat['fixed'] }}</td>
                                @if ($isStaff)<td class="num">{{ $cat['rejected'] }}</td>@endif
                                <td>{{ $fmtDur($cat['median_resolve_seconds']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
        </tr>
    </tbody>
</table>

<div class="sec-title">4. Daftar Ruangan dengan Masalah Aktif (Belum Diperbaiki)</div>
@if ($active_rooms->isEmpty())
    <div class="empty-box">Seluruh ruangan pada cakupan filter ini berada dalam kondisi normal (tidak ada laporan aktif).</div>
@else
    <table class="data">
        <thead>
            <tr>
                <th>Kode Ruangan</th>
                <th>Nama Ruangan</th>
                <th>Gedung &amp; Lantai</th>
                <th class="num">Aktif</th>
                <th class="num">Menunggu</th>
                <th class="num">Dikerjakan</th>
                <th class="num">Mendesak</th>
                <th>Ringkasan Kategori</th>
                <th>Laporan Terlama</th>
                <th>Kondisi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($active_rooms as $ar)
                <tr>
                    <td class="mono"><strong>{{ $ar['room']?->code ?? '-' }}</strong></td>
                    <td>{{ $ar['room']?->name ?? '-' }}</td>
                    <td>{{ $ar['room'] ? $ar['room']->location() : '-' }}</td>
                    <td class="num"><strong>{{ $ar['unfixed_count'] }}</strong></td>
                    <td class="num">{{ $ar['waiting_count'] }}</td>
                    <td class="num">{{ $ar['in_progress_count'] }}</td>
                    <td class="num">{{ $ar['urgent_count'] }}</td>
                    <td>{{ $ar['categories_summary'] }}</td>
                    <td>{{ $fmtDt($ar['oldest_at']) }}</td>
                    <td><span class="badge {{ $ar['condition_label'] === 'Mendesak' ? 'b-red' : 'b-amber' }}">{{ $ar['condition_label'] }}</span></td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if ($isStaff)
    <div class="sec-title">5. Ringkasan Penanganan per Teknisi</div>
    @if ($by_technician->isEmpty())
        <div class="empty-box">Belum ada aktivitas penanganan oleh teknisi pada cakupan filter ini.</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th>Teknisi</th>
                    <th>NIP / ID</th>
                    <th class="num">Sedang Dikerjakan</th>
                    <th class="num">Diselesaikan</th>
                    <th class="num">Ditutup Bodong</th>
                    <th>Median Durasi Penyelesaian</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($by_technician as $tech)
                    <tr>
                        <td><strong>{{ $tech['name'] }}</strong></td>
                        <td class="mono">{{ $tech['identifier'] }}</td>
                        <td class="num">{{ $tech['in_progress'] }}</td>
                        <td class="num"><strong>{{ $tech['fixed'] }}</strong></td>
                        <td class="num">{{ $tech['rejected'] }}</td>
                        <td>{{ $fmtDur($tech['median_resolve_seconds']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endif

<div class="page-break"></div>
<div class="sec-title">{{ $isStaff ? '6' : '5' }}. Rincian Lengkap Laporan Belum Diperbaiki ({{ $unfixed->count() }} Laporan)</div>
<p class="sec-sub">Diurutkan berdasarkan prioritas mendesak, status pengerjaan aktif, jumlah konfirmasi pelapor, dan waktu masuk paling awal.</p>
@if ($unfixed->isEmpty())
    <div class="empty-box">Tidak ada laporan yang belum diperbaiki pada cakupan filter ini.</div>
@else
    <table class="data">
        <thead>
            <tr>
                <th class="num" style="width: 3%;">No</th>
                @if ($isStaff)<th style="width: 9%;">Tiket</th>@endif
                <th style="width: 15%;">Lokasi Ruangan</th>
                <th style="width: 10%;">Kategori</th>
                <th style="width: {{ $isStaff ? '24%' : '33%' }};">Deskripsi Kerusakan</th>
                <th style="width: 11%;">Status &amp; Prioritas</th>
                <th class="num" style="width: 5%;">Duk.</th>
                @if ($isStaff)<th style="width: 11%;">Pelapor</th>@endif
                <th style="width: 12%;">Waktu &amp; Usia</th>
                <th style="width: 10%;">Teknisi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($unfixed as $idx => $r)
                @php
                    $statusBadge = $r->status === Report::SEDANG_DIKERJAKAN ? 'b-amber' : 'b-blue';
                    $statusText = $r->status === Report::SEDANG_DIKERJAKAN ? 'Dikerjakan' : 'Menunggu';
                @endphp
                <tr>
                    <td class="num">{{ $idx + 1 }}</td>
                    @if ($isStaff)<td class="mono"><strong>#{{ $r->number }}</strong></td>@endif
                    <td>
                        <strong class="mono">{{ $r->room?->code ?? '-' }}</strong><br>
                        {{ $r->room?->name ?? '-' }}<br>
                        <span class="muted">{{ $r->room ? $r->room->location() : '-' }}</span>
                    </td>
                    <td>{{ $r->categoryLabel() }}</td>
                    <td>{{ $r->description }}</td>
                    <td>
                        <span class="badge {{ $statusBadge }}">{{ $statusText }}</span>
                        @if ($r->is_urgent)
                            <div style="margin-top: 2px;"><span class="badge b-red">Mendesak</span></div>
                        @endif
                    </td>
                    <td class="num">{{ $r->confirmationsCount() }}</td>
                    @if ($isStaff)
                        <td>
                            {{ $r->reporter?->name ?? '-' }}<br>
                            <span class="mono muted">{{ $r->reporter?->identifier ?? '-' }}</span>
                        </td>
                    @endif
                    <td>
                        Lapor: {{ $fmtDt($r->created_at) }}<br>
                        @if ($r->started_at)
                            Mulai: {{ $fmtDt($r->started_at) }}<br>
                        @endif
                        <span class="muted">Usia: {{ Format::duration($r->ageSeconds()) }}</span>
                    </td>
                    <td>{{ $r->technician?->name ?? 'Belum ditangani' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if ($fixed->isNotEmpty() || $unfixed->isNotEmpty())
    <div class="page-break"></div>
@endif
<div class="sec-title">{{ $isStaff ? '7' : '6' }}. Rincian Lengkap Laporan Sudah Diperbaiki / Selesai ({{ $fixed->count() }} Laporan)</div>
<p class="sec-sub">Memuat riwayat perbaikan lengkap beserta durasi respon, durasi total penyelesaian, teknisi penangan, dan catatan hasil perbaikan lapangan.</p>
@if ($fixed->isEmpty())
    <div class="empty-box">Belum ada laporan selesai diperbaiki pada cakupan filter ini.</div>
@else
    <table class="data">
        <thead>
            <tr>
                <th class="num" style="width: 3%;">No</th>
                @if ($isStaff)<th style="width: 9%;">Tiket</th>@endif
                <th style="width: 14%;">Lokasi Ruangan</th>
                <th style="width: 9%;">Kategori</th>
                <th style="width: {{ $isStaff ? '18%' : '25%' }};">Deskripsi Kerusakan</th>
                @if ($isStaff)<th style="width: 10%;">Pelapor</th>@endif
                <th style="width: 14%;">Linimasa &amp; Durasi</th>
                <th style="width: 9%;">Teknisi</th>
                <th style="width: {{ $isStaff ? '14%' : '18%' }};">Catatan Perbaikan</th>
                <th style="width: 8%;">Bukti Foto</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($fixed as $idx => $r)
                @php
                    $respDur = ($r->started_at && $r->created_at)
                        ? Format::duration((int) $r->created_at->diffInSeconds($r->started_at, true))
                        : '-';
                @endphp
                <tr>
                    <td class="num">{{ $idx + 1 }}</td>
                    @if ($isStaff)<td class="mono"><strong>#{{ $r->number }}</strong></td>@endif
                    <td>
                        <strong class="mono">{{ $r->room?->code ?? '-' }}</strong><br>
                        {{ $r->room?->name ?? '-' }}<br>
                        <span class="muted">{{ $r->room ? $r->room->location() : '-' }}</span>
                    </td>
                    <td>
                        {{ $r->categoryLabel() }}
                        @if ($r->is_urgent)
                            <div style="margin-top: 2px;"><span class="badge b-red">Eks Mendesak</span></div>
                        @endif
                    </td>
                    <td>{{ $r->description }}<br><span class="muted">{{ $r->confirmationsCount() }} dukungan</span></td>
                    @if ($isStaff)
                        <td>
                            {{ $r->reporter?->name ?? '-' }}<br>
                            <span class="mono muted">{{ $r->reporter?->identifier ?? '-' }}</span>
                        </td>
                    @endif
                    <td>
                        Lapor: {{ $fmtDt($r->created_at) }}<br>
                        @if ($r->started_at)
                            Mulai: {{ $fmtDt($r->started_at) }} ({{ $respDur }})<br>
                        @endif
                        Selesai: {{ $fmtDt($r->resolved_at) }}<br>
                        <strong>Total: {{ Format::duration($r->ageSeconds()) }}</strong>
                    </td>
                    <td>{{ $r->technician?->name ?? '-' }}</td>
                    <td>{{ $r->technician_note ?: 'Diselesaikan tanpa catatan tambahan.' }}</td>
                    <td>
                        <span class="badge b-green">Before + After</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if ($isStaff && ($rejected->isNotEmpty() || $meta['scope_key'] === 'ditolak'))
    <div class="page-break"></div>
    <div class="sec-title">8. Rincian Laporan Ditolak / Tidak Valid (Bodong) &amp; Audit ({{ $rejected->count() }} Laporan)</div>
    <p class="sec-sub">Khusus Admin dan Teknisi: memuat laporan yang ditutup sebagai tidak valid di lokasi beserta alasan penolakan dan catatan audit.</p>
    @if ($rejected->isEmpty())
        <div class="empty-box">Tidak ada laporan ditolak pada cakupan filter ini.</div>
    @else
        <table class="data">
            <thead>
                <tr>
                    <th class="num" style="width: 3%;">No</th>
                    <th style="width: 9%;">Tiket</th>
                    <th style="width: 14%;">Lokasi Ruangan</th>
                    <th style="width: 10%;">Kategori</th>
                    <th style="width: 18%;">Deskripsi Awal</th>
                    <th style="width: 11%;">Pelapor</th>
                    <th style="width: 15%;">Alasan Penolakan</th>
                    <th style="width: 12%;">Pemeriksa &amp; Waktu</th>
                    <th style="width: 8%;">Catatan / Foto</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rejected as $idx => $r)
                    <tr>
                        <td class="num">{{ $idx + 1 }}</td>
                        <td class="mono"><strong>#{{ $r->number }}</strong></td>
                        <td>
                            <strong class="mono">{{ $r->room?->code ?? '-' }}</strong><br>
                            {{ $r->room?->name ?? '-' }}
                        </td>
                        <td>{{ $r->categoryLabel() }}</td>
                        <td>{{ $r->description }}</td>
                        <td>
                            {{ $r->reporter?->name ?? '-' }}<br>
                            <span class="mono muted">{{ $r->reporter?->identifier ?? '-' }}</span>
                        </td>
                        <td>{{ $r->reject_reason ?: ($r->flagged_reason ?: '-') }}</td>
                        <td>
                            Ditolak: {{ $r->rejector?->name ?? '-' }}<br>
                            <span class="muted">{{ $fmtDt($r->rejected_at) }}</span>
                            @if ($r->auditor)
                                <br>Audit: {{ $r->auditor->name }}
                            @endif
                        </td>
                        <td>
                            {{ $r->audit_note ?: ($r->technician_note ?: '-') }}
                            @if ($r->photo_rejection)
                                <div style="margin-top: 2px;"><span class="badge b-gray">Foto Lapangan</span></div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endif
</body>
</html>
