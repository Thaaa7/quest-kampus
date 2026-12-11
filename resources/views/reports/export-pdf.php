<?php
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Rekapitulasi &amp; Rincian Laporan Fasilitas Kampus</title>
<style>
    @font-face { font-family: 'Jakarta'; font-weight: 400; src: url('<?= e(resource_path('fonts/PlusJakartaSans-Regular.ttf')) ?>') format('truetype'); }
    @font-face { font-family: 'Jakarta'; font-weight: 700; src: url('<?= e(resource_path('fonts/PlusJakartaSans-Bold.ttf')) ?>') format('truetype'); }
    @font-face { font-family: 'Mono'; font-weight: 500; src: url('<?= e(resource_path('fonts/IBMPlexMono-Medium.ttf')) ?>') format('truetype'); }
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
    Lapor Fasilitas Kampus · Rekapitulasi &amp; Rincian Laporan · Dicetak <?= e($fmtDt($meta['generated_at'])) ?> (<?= e($meta['generated_by_role']) ?>: <?= e($meta['generated_by_name']) ?>)
</div>

<div class="header-accent"></div>
<table class="header-box">
    <tr>
        <td style="width: 58%;">
            <table style="border-collapse: collapse;">
                <tr>
                    <td style="padding: 0 10px 0 0; border: none;"><img src="<?= e($logoSrc) ?>" alt="Logo" class="logo-img"></td>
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
                    <td><strong><?= e($fmtDt($meta['generated_at'])) ?></strong></td>
                </tr>
                <tr>
                    <td class="muted">Diunduh Oleh</td>
                    <td><strong><?= e($meta['generated_by_name']) ?></strong> (<?= e($meta['generated_by_role']) ?>)</td>
                </tr>
                <tr>
                    <td class="muted">Periode &amp; Cakupan</td>
                    <td><?= e($meta['period_label']) ?> · <?= e($meta['scope_label']) ?></td>
                </tr>
                <tr>
                    <td class="muted">Filter Lokasi/Kat.</td>
                    <td><?= e($meta['building_label']) ?> · <?= e($meta['category_label']) ?></td>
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
            <div class="kpi-val"><?= e(Format::number($summary['total'])) ?></div>
            <div class="kpi-note"><?= e(Format::number($summary['valid_total'])) ?> valid · <?= e(Format::number($summary['total_confirmations'])) ?> dukungan</div>
        </td>
        <td class="kpi-card" style="border-top: 3px solid #D97706;">
            <div class="kpi-label">Belum Diperbaiki</div>
            <div class="kpi-val" style="color: #B45309;"><?= e(Format::number($summary['unfixed_total'])) ?></div>
            <div class="kpi-note"><?= e(Format::number($summary['waiting'])) ?> menunggu · <?= e(Format::number($summary['in_progress'])) ?> dikerjakan</div>
        </td>
        <td class="kpi-card" style="border-top: 3px solid #DC2626;">
            <div class="kpi-label">Prioritas Mendesak Aktif</div>
            <div class="kpi-val" style="color: #B91C1C;"><?= e(Format::number($summary['urgent_open'])) ?></div>
            <div class="kpi-note"><?= e(Format::number($summary['rooms_affected'])) ?> dari <?= e(Format::number($summary['rooms_total'])) ?> ruangan terdampak</div>
        </td>
        <td class="kpi-card" style="border-top: 3px solid #16A34A;">
            <div class="kpi-label">Sudah Diperbaiki</div>
            <div class="kpi-val" style="color: #15803D;"><?= e(Format::number($summary['fixed_total'])) ?></div>
            <div class="kpi-note">Tingkat penyelesaian <?= e(number_format($summary['completion_rate'], 1, ',', '.')) ?>%</div>
        </td>
        <?php if ($isStaff): ?>
            <td class="kpi-card" style="border-top: 3px solid #64748B;">
                <div class="kpi-label">Ditolak / Tidak Valid</div>
                <div class="kpi-val" style="color: #475569;"><?= e(Format::number($summary['rejected_total'])) ?></div>
                <div class="kpi-note">Rasio laporan valid <?= e(number_format($summary['validity_rate'], 1, ',', '.')) ?>%</div>
            </td>
        <?php else: ?>
            <td class="kpi-card" style="border-top: 3px solid #0284C7;">
                <div class="kpi-label">Median Durasi Perbaikan</div>
                <div class="kpi-val" style="font-size: 13px;"><?= e($fmtDur($summary['median_resolve_seconds'])) ?></div>
                <div class="kpi-note">Respon rata-rata <?= e($fmtDur($summary['avg_response_seconds'])) ?></div>
            </td>
        <?php endif; ?>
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
            <td><strong><?= e($fmtDur($summary['median_resolve_seconds'])) ?></strong></td>
            <td>Ruangan terdampak masalah aktif saat ini</td>
            <td><strong><?= e(Format::number($summary['rooms_affected'])) ?></strong> dari <?= e(Format::number($summary['rooms_total'])) ?> ruangan</td>
        </tr>
        <tr>
            <td>Rata-rata durasi perbaikan (selesai)</td>
            <td><?= e($fmtDur($summary['avg_resolve_seconds'])) ?></td>
            <td>Kasus mendesak yang sudah berhasil diselesaikan</td>
            <td><?= e(Format::number($summary['fixed_was_urgent'])) ?> laporan</td>
        </tr>
        <tr>
            <td>Perbaikan tercepat / terlama</td>
            <td><?= e($fmtDur($summary['fastest_resolve_seconds'])) ?> / <?= e($fmtDur($summary['slowest_resolve_seconds'])) ?></td>
            <td>Usia laporan terbuka paling lama menunggu</td>
            <td><?= e($fmtDur($summary['oldest_open_seconds'])) ?></td>
        </tr>
        <tr>
            <td>Rata-rata waktu respon teknisi (lapor hingga mulai dikerjakan)</td>
            <td><?= e($fmtDur($summary['avg_response_seconds'])) ?></td>
            <td>Total konfirmasi pelapor pada laporan dalam cakupan</td>
            <td><?= e(Format::number($summary['total_confirmations'])) ?> konfirmasi</td>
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
                            <?php if ($isStaff): ?><th class="num">Ditolak</th><?php endif; ?>
                            <th class="num">% Selesai</th>
                            <th>Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($by_building) > 0): foreach ($by_building as $row): ?>
                            <?php
                                $bBadge = match ($row['condition_label']) {
                                    'Mendesak' => 'b-red',
                                    'Ada Laporan Aktif' => 'b-amber',
                                    default => 'b-green',
                                };
                            ?>
                            <tr>
                                <td><strong><?= e($row['building']->name) ?></strong> <span class="mono muted">(<?= e($row['building']->code) ?>)</span></td>
                                <td class="num"><?= e($row['rooms_count']) ?></td>
                                <td class="num"><?= e($row['total']) ?></td>
                                <td class="num"><?= e($row['unfixed']) ?></td>
                                <td class="num"><?= e($row['urgent_open']) ?></td>
                                <td class="num"><?= e($row['fixed']) ?></td>
                                <?php if ($isStaff): ?><td class="num"><?= e($row['rejected']) ?></td><?php endif; ?>
                                <td class="num"><?= e(number_format($row['completion_rate'], 1, ',', '.')) ?>%</td>
                                <td><span class="badge <?= e($bBadge) ?>"><?= e($row['condition_label']) ?></span></td>
                            </tr>
                        <?php endforeach; else: ?>
                            <tr><td colspan="<?= e($isStaff ? 9 : 8) ?>" class="ctr muted">Tidak ada data gedung.</td></tr>
                        <?php endif; ?>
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
                            <?php if ($isStaff): ?><th class="num">Ditolak</th><?php endif; ?>
                            <th>Median Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($by_category as $cat): ?>
                            <tr>
                                <td><strong><?= e($cat['label']) ?></strong></td>
                                <td class="num"><?= e($cat['total']) ?></td>
                                <td class="num"><?= e(number_format($cat['share_pct'], 1, ',', '.')) ?>%</td>
                                <td class="num"><?= e($cat['unfixed']) ?></td>
                                <td class="num"><?= e($cat['urgent_open']) ?></td>
                                <td class="num"><?= e($cat['fixed']) ?></td>
                                <?php if ($isStaff): ?><td class="num"><?= e($cat['rejected']) ?></td><?php endif; ?>
                                <td><?= e($fmtDur($cat['median_resolve_seconds'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </td>
        </tr>
    </tbody>
</table>

<div class="sec-title">4. Daftar Ruangan dengan Masalah Aktif (Belum Diperbaiki)</div>
<?php if (count($active_rooms) === 0): ?>
    <div class="empty-box">Seluruh ruangan pada cakupan filter ini berada dalam kondisi normal (tidak ada laporan aktif).</div>
<?php else: ?>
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
            <?php foreach ($active_rooms as $ar): ?>
                <tr>
                    <td class="mono"><strong><?= e($ar['room']?->code ?? '-') ?></strong></td>
                    <td><?= e($ar['room']?->name ?? '-') ?></td>
                    <td><?= e($ar['room'] ? $ar['room']->location() : '-') ?></td>
                    <td class="num"><strong><?= e($ar['unfixed_count']) ?></strong></td>
                    <td class="num"><?= e($ar['waiting_count']) ?></td>
                    <td class="num"><?= e($ar['in_progress_count']) ?></td>
                    <td class="num"><?= e($ar['urgent_count']) ?></td>
                    <td><?= e($ar['categories_summary']) ?></td>
                    <td><?= e($fmtDt($ar['oldest_at'])) ?></td>
                    <td><span class="badge <?= e($ar['condition_label'] === 'Mendesak' ? 'b-red' : 'b-amber') ?>"><?= e($ar['condition_label']) ?></span></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if ($isStaff): ?>
    <div class="sec-title">5. Ringkasan Penanganan per Teknisi</div>
    <?php if (count($by_technician) === 0): ?>
        <div class="empty-box">Belum ada aktivitas penanganan oleh teknisi pada cakupan filter ini.</div>
    <?php else: ?>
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
                <?php foreach ($by_technician as $tech): ?>
                    <tr>
                        <td><strong><?= e($tech['name']) ?></strong></td>
                        <td class="mono"><?= e($tech['identifier']) ?></td>
                        <td class="num"><?= e($tech['in_progress']) ?></td>
                        <td class="num"><strong><?= e($tech['fixed']) ?></strong></td>
                        <td class="num"><?= e($tech['rejected']) ?></td>
                        <td><?= e($fmtDur($tech['median_resolve_seconds'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>

<div class="page-break"></div>
<div class="sec-title"><?= e($isStaff ? '6' : '5') ?>. Rincian Lengkap Laporan Belum Diperbaiki (<?= e(count($unfixed)) ?> Laporan)</div>
<p class="sec-sub">Diurutkan berdasarkan prioritas mendesak, status pengerjaan aktif, jumlah konfirmasi pelapor, dan waktu masuk paling awal.</p>
<?php if (count($unfixed) === 0): ?>
    <div class="empty-box">Tidak ada laporan yang belum diperbaiki pada cakupan filter ini.</div>
<?php else: ?>
    <table class="data">
        <thead>
            <tr>
                <th class="num" style="width: 3%;">No</th>
                <?php if ($isStaff): ?><th style="width: 9%;">Tiket</th><?php endif; ?>
                <th style="width: 15%;">Lokasi Ruangan</th>
                <th style="width: 10%;">Kategori</th>
                <th style="width: <?= e($isStaff ? '24%' : '33%') ?>;">Deskripsi Kerusakan</th>
                <th style="width: 11%;">Status &amp; Prioritas</th>
                <th class="num" style="width: 5%;">Duk.</th>
                <?php if ($isStaff): ?><th style="width: 11%;">Pelapor</th><?php endif; ?>
                <th style="width: 12%;">Waktu &amp; Usia</th>
                <th style="width: 10%;">Teknisi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($unfixed as $idx => $r): ?>
                <?php
                    $statusBadge = $r->status === Report::SEDANG_DIKERJAKAN ? 'b-amber' : 'b-blue';
                    $statusText = $r->status === Report::SEDANG_DIKERJAKAN ? 'Dikerjakan' : 'Menunggu';
                ?>
                <tr>
                    <td class="num"><?= e($idx + 1) ?></td>
                    <?php if ($isStaff): ?><td class="mono"><strong>#<?= e($r->number) ?></strong></td><?php endif; ?>
                    <td>
                        <strong class="mono"><?= e($r->room?->code ?? '-') ?></strong><br>
                        <?= e($r->room?->name ?? '-') ?><br>
                        <span class="muted"><?= e($r->room ? $r->room->location() : '-') ?></span>
                    </td>
                    <td><?= e($r->categoryLabel()) ?></td>
                    <td><?= e($r->description) ?></td>
                    <td>
                        <span class="badge <?= e($statusBadge) ?>"><?= e($statusText) ?></span>
                        <?php if ($r->is_urgent): ?>
                            <div style="margin-top: 2px;"><span class="badge b-red">Mendesak</span></div>
                        <?php endif; ?>
                    </td>
                    <td class="num"><?= e($r->confirmationsCount()) ?></td>
                    <?php if ($isStaff): ?>
                        <td>
                            <?= e($r->reporter?->name ?? '-') ?><br>
                            <span class="mono muted"><?= e($r->reporter?->identifier ?? '-') ?></span>
                        </td>
                    <?php endif; ?>
                    <td>
                        Lapor: <?= e($fmtDt($r->created_at)) ?><br>
                        <?php if ($r->started_at): ?>
                            Mulai: <?= e($fmtDt($r->started_at)) ?><br>
                        <?php endif; ?>
                        <span class="muted">Usia: <?= e(Format::duration($r->ageSeconds())) ?></span>
                    </td>
                    <td><?= e($r->technician?->name ?? 'Belum ditangani') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if (count($fixed) > 0 || count($unfixed) > 0): ?>
    <div class="page-break"></div>
<?php endif; ?>
<div class="sec-title"><?= e($isStaff ? '7' : '6') ?>. Rincian Lengkap Laporan Sudah Diperbaiki / Selesai (<?= e(count($fixed)) ?> Laporan)</div>
<p class="sec-sub">Memuat riwayat perbaikan lengkap beserta durasi respon, durasi total penyelesaian, teknisi penangan, dan catatan hasil perbaikan lapangan.</p>
<?php if (count($fixed) === 0): ?>
    <div class="empty-box">Belum ada laporan selesai diperbaiki pada cakupan filter ini.</div>
<?php else: ?>
    <table class="data">
        <thead>
            <tr>
                <th class="num" style="width: 3%;">No</th>
                <?php if ($isStaff): ?><th style="width: 9%;">Tiket</th><?php endif; ?>
                <th style="width: 14%;">Lokasi Ruangan</th>
                <th style="width: 9%;">Kategori</th>
                <th style="width: <?= e($isStaff ? '18%' : '25%') ?>;">Deskripsi Kerusakan</th>
                <?php if ($isStaff): ?><th style="width: 10%;">Pelapor</th><?php endif; ?>
                <th style="width: 14%;">Linimasa &amp; Durasi</th>
                <th style="width: 9%;">Teknisi</th>
                <th style="width: <?= e($isStaff ? '14%' : '18%') ?>;">Catatan Perbaikan</th>
                <th style="width: 8%;">Bukti Foto</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($fixed as $idx => $r): ?>
                <?php
                    $respDur = ($r->started_at && $r->created_at)
                        ? Format::duration(seconds_between($r->created_at, $r->started_at))
                        : '-';
                ?>
                <tr>
                    <td class="num"><?= e($idx + 1) ?></td>
                    <?php if ($isStaff): ?><td class="mono"><strong>#<?= e($r->number) ?></strong></td><?php endif; ?>
                    <td>
                        <strong class="mono"><?= e($r->room?->code ?? '-') ?></strong><br>
                        <?= e($r->room?->name ?? '-') ?><br>
                        <span class="muted"><?= e($r->room ? $r->room->location() : '-') ?></span>
                    </td>
                    <td>
                        <?= e($r->categoryLabel()) ?>
                        <?php if ($r->is_urgent): ?>
                            <div style="margin-top: 2px;"><span class="badge b-red">Eks Mendesak</span></div>
                        <?php endif; ?>
                    </td>
                    <td><?= e($r->description) ?><br><span class="muted"><?= e($r->confirmationsCount()) ?> dukungan</span></td>
                    <?php if ($isStaff): ?>
                        <td>
                            <?= e($r->reporter?->name ?? '-') ?><br>
                            <span class="mono muted"><?= e($r->reporter?->identifier ?? '-') ?></span>
                        </td>
                    <?php endif; ?>
                    <td>
                        Lapor: <?= e($fmtDt($r->created_at)) ?><br>
                        <?php if ($r->started_at): ?>
                            Mulai: <?= e($fmtDt($r->started_at)) ?> (<?= e($respDur) ?>)<br>
                        <?php endif; ?>
                        Selesai: <?= e($fmtDt($r->resolved_at)) ?><br>
                        <strong>Total: <?= e(Format::duration($r->ageSeconds())) ?></strong>
                    </td>
                    <td><?= e($r->technician?->name ?? '-') ?></td>
                    <td><?= e($r->technician_note ?: 'Diselesaikan tanpa catatan tambahan.') ?></td>
                    <td>
                        <span class="badge b-green">Before + After</span>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if ($isStaff && (count($rejected) > 0 || $meta['scope_key'] === 'ditolak')): ?>
    <div class="page-break"></div>
    <div class="sec-title">8. Rincian Laporan Ditolak / Tidak Valid (Bodong) &amp; Audit (<?= e(count($rejected)) ?> Laporan)</div>
    <p class="sec-sub">Khusus Admin dan Teknisi: memuat laporan yang ditutup sebagai tidak valid di lokasi beserta alasan penolakan dan catatan audit.</p>
    <?php if (count($rejected) === 0): ?>
        <div class="empty-box">Tidak ada laporan ditolak pada cakupan filter ini.</div>
    <?php else: ?>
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
                <?php foreach ($rejected as $idx => $r): ?>
                    <tr>
                        <td class="num"><?= e($idx + 1) ?></td>
                        <td class="mono"><strong>#<?= e($r->number) ?></strong></td>
                        <td>
                            <strong class="mono"><?= e($r->room?->code ?? '-') ?></strong><br>
                            <?= e($r->room?->name ?? '-') ?>
                        </td>
                        <td><?= e($r->categoryLabel()) ?></td>
                        <td><?= e($r->description) ?></td>
                        <td>
                            <?= e($r->reporter?->name ?? '-') ?><br>
                            <span class="mono muted"><?= e($r->reporter?->identifier ?? '-') ?></span>
                        </td>
                        <td><?= e($r->reject_reason ?: ($r->flagged_reason ?: '-')) ?></td>
                        <td>
                            Ditolak: <?= e($r->rejector?->name ?? '-') ?><br>
                            <span class="muted"><?= e($fmtDt($r->rejected_at)) ?></span>
                            <?php if ($r->auditor): ?>
                                <br>Audit: <?= e($r->auditor->name) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= e($r->audit_note ?: ($r->technician_note ?: '-')) ?>
                            <?php if ($r->photo_rejection): ?>
                                <div style="margin-top: 2px;"><span class="badge b-gray">Foto Lapangan</span></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>
</body>
</html>
