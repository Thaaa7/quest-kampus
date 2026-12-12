<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Laporan Sarpras · <?= e($number) ?></title>
<style>
    @page { margin: 34px 46px 56px 46px; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'DejaVu Serif', serif; font-size: 10.5px; line-height: 1.45; color: #111827; }
    .page-break { page-break-before: always; }
    table { border-collapse: collapse; }

    .kop { width: 100%; border-bottom: 3px double #111827; margin-bottom: 14px; }
    .kop td { vertical-align: middle; padding: 0 0 8px 0; }
    .kop .logo { width: 82px; }
    .kop .logo img { width: 78px; height: auto; }
    .kop .text { text-align: center; }
    .kop .ministry { font-size: 11.5px; text-transform: uppercase; }
    .kop .univ { font-size: 15px; font-weight: bold; text-transform: uppercase; }
    .kop .faculty { font-size: 14px; font-weight: bold; text-transform: uppercase; }
    .kop .unit { font-size: 10px; font-weight: bold; text-transform: uppercase; }
    .kop .addr { font-size: 9px; }

    .meta { width: 100%; margin-bottom: 10px; }
    .meta td { padding: 1px 4px 1px 0; vertical-align: top; }
    .meta .label { width: 62px; }
    .meta .colon { width: 10px; }
    .meta .date { text-align: right; white-space: nowrap; }

    p { margin: 0 0 7px 0; text-align: justify; }

    .grid { width: 100%; margin: 6px 0 12px 0; }
    .grid td, .grid th { border: 1px solid #6B7280; padding: 4px 5px; vertical-align: top; }
    .grid th { background: #E5E7EB; font-weight: bold; text-align: center; }
    .grid .key { font-weight: bold; width: 18%; }
    .center { text-align: center; }

    .sign { width: 100%; margin-top: 14px; page-break-inside: avoid; }
    .sign td { width: 50%; vertical-align: top; text-align: center; padding: 0 8px 12px 8px; }
    .sign .qr { width: 64px; height: 64px; margin: 4px 0; }
    .sign .blank { height: 64px; }
    .sign .name { font-weight: bold; text-decoration: underline; }
    .hint { font-size: 8px; font-style: italic; color: #6B7280; }

    .note { border-top: 1px solid #6B7280; margin-top: 10px; padding-top: 4px; font-size: 8px; color: #374151; page-break-inside: avoid; }
    .note p { margin: 0 0 2px 0; text-align: left; }

    h2 { font-size: 12px; margin: 0 0 4px 0; }
    h3 { font-size: 11px; text-align: center; margin: 8px 0 2px 0; }
    .sub { text-align: center; font-style: italic; margin-bottom: 10px; }
    .item { width: 100%; margin-bottom: 14px; page-break-inside: avoid; }
    .item td { border: 1px solid #6B7280; padding: 5px; vertical-align: top; width: 50%; }
    .item .head { background: #E5E7EB; font-weight: bold; }
    .item .photo { text-align: center; height: 190px; vertical-align: middle; }
    .item .photo img { max-width: 100%; max-height: 180px; }
    .item .empty { color: #6B7280; font-style: italic; }

    .footer { position: fixed; bottom: -34px; left: 0; right: 0; border-top: 1px solid #D1D5DB; padding-top: 3px; font-size: 8px; color: #6B7280; }
</style>
</head>
<body>
<div class="footer">Lapor Fasilitas Kampus · FTK Undiksha · Nomor <?= e($number) ?></div>

<table class="kop">
    <tr>
        <td class="logo"><img src="<?= e($logo_left) ?>" alt="Logo Universitas Pendidikan Ganesha"></td>
        <td class="text">
            <div class="ministry"><?= e($letterhead['ministry']) ?></div>
            <div class="univ"><?= e($letterhead['university']) ?></div>
            <div class="faculty"><?= e($letterhead['faculty']) ?></div>
            <div class="unit"><?= e($letterhead['unit']) ?></div>
            <div class="addr"><?= e($letterhead['address']) ?></div>
            <div class="addr"><?= e($letterhead['contact']) ?></div>
        </td>
        <td class="logo" style="text-align: right;"><img src="<?= e($logo_right) ?>" alt="Logo BEM Fakultas Teknik dan Kejuruan"></td>
    </tr>
</table>

<table class="meta">
    <tr>
        <td class="label">Nomor</td><td class="colon">:</td><td><?= e($number) ?></td>
        <td class="date">Singaraja, <?= e($date) ?></td>
    </tr>
    <tr><td class="label">Lampiran</td><td class="colon">:</td><td colspan="2">1 (satu) berkas dokumentasi foto sebelum dan sesudah perbaikan</td></tr>
    <tr><td class="label">Hal</td><td class="colon">:</td><td colspan="2"><strong>Laporan Kerusakan dan Penyelesaian Perbaikan Sarana Prasarana</strong></td></tr>
</table>

<p style="margin-bottom: 8px;">Yth. <?= e($recipient) ?></p>
<p>Dengan hormat,</p>
<p>Sehubungan dengan pelaksanaan pemantauan, pelaporan, dan pemeliharaan fasilitas ruang perkuliahan maupun laboratorium melalui Sistem Informasi Kampus Quest di lingkungan Fakultas Teknik dan Kejuruan, Universitas Pendidikan Ganesha, bersama ini disampaikan laporan rekapitulasi barang/fasilitas yang mengalami kerusakan dan telah selesai diperbaiki pada periode <strong><?= e($period) ?></strong> sebagai bentuk transparansi informasi dan pertanggungjawaban pemeliharaan sarana prasarana bagi pimpinan fakultas serta sivitas akademika, dengan rincian sebagai berikut:</p>

<table class="grid">
    <tr>
        <td class="key">Periode Pelaporan</td><td style="width: 32%;"><?= e($period) ?></td>
        <td class="key">Total Laporan Masuk</td><td><?= e($total) ?> tiket</td>
    </tr>
    <tr>
        <td class="key">Cakupan Lokasi</td><td><?= e($scope) ?></td>
        <td class="key">Total Selesai Diperbaiki</td><td><?= e($total_fixed) ?> tiket</td>
    </tr>
    <tr>
        <td class="key">Jenis Laporan</td><td><?= e($type) ?></td>
        <td class="key">Diunduh Oleh</td><td><?= e($downloader['name']) ?> (<?= e($downloader['role']) ?> - <?= e($downloader['id']) ?>)</td>
    </tr>
</table>

<p style="margin-bottom: 2px;"><strong>Rekapitulasi Barang Rusak dan Telah Diperbaiki:</strong></p>
<table class="grid">
    <thead>
        <tr><th style="width: 5%;">No.</th><th style="width: 22%;">Tiket &amp; Lokasi</th><th style="width: 25%;">Barang &amp; Kerusakan</th><th style="width: 25%;">Tindakan &amp; Teknisi</th><th>Waktu &amp; Status</th></tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $i => $row): ?>
            <tr>
                <td class="center"><?= $i + 1 ?></td>
                <td><strong><?= e($row['ticket']) ?></strong> (QR: <?= e($row['qr_code']) ?>)<br><?= e($row['building']) ?> - <?= e($row['room']) ?></td>
                <td><strong><?= e($row['item']) ?></strong><br>Kerusakan: <?= e($row['damage']) ?></td>
                <td><?= e($row['action']) ?><br>(Teknisi: <?= e($row['technician']) ?>)</td>
                <td>Lapor: <?= e($row['reported_at']) ?><br>Selesai: <?= e($row['resolved_at'] ?? 'Dalam pengerjaan') ?><br>Status: <strong><?= e($row['status']) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        <?php if (! $rows): ?>
            <tr><td colspan="5" class="center">Tidak ada laporan pada periode dan cakupan ini.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<p>Adapun bukti dokumentasi foto kondisi barang sebelum perbaikan (before) dan sesudah perbaikan (after) dilampirkan pada bagian lampiran laporan ini. Demikian laporan kerusakan dan perbaikan sarana prasarana ini disampaikan sebagai bahan pertanggungjawaban. Atas perhatian dan kerja sama Bapak/Ibu serta seluruh sivitas akademika, kami ucapkan terima kasih.</p>

<?php
    $signBlock = function (string $title, ?array $signer, string $idLabel): string {
        $html = $title.'<br>';
        if ($signer) {
            $html .= '<img class="qr" src="'.e($signer['qr']).'" alt="QR verifikasi"><br><span class="hint">QR Verifikasi</span><br>';
            $html .= '<span class="name">'.e($signer['name']).'</span><br>'.e($idLabel).' '.e($signer['id'] ?: '-');
        } else {
            $html .= '<div class="blank"></div><span class="hint">Tanda Tangan / QR Verifikasi</span><br>';
            $html .= '<span class="name">........................................</span><br>'.e($idLabel).' -';
        }

        return $html;
    };
?>
<table class="sign">
    <tr>
        <td><?= $signBlock('Teknisi Pelaksana,', $signers['technician'], 'NIP/NIK') ?></td>
        <td><?= $signBlock('Administrator Sistem / Koordinator Sarpras,', $signers['admin'], 'NIP/NIM') ?></td>
    </tr>
    <tr>
        <td colspan="2"><?= $signBlock('Mengetahui,<br>Wakil Dekan II Fakultas Teknik dan Kejuruan<br>Universitas Pendidikan Ganesha', $signers['vice_dean'], 'NIP') ?></td>
    </tr>
</table>

<div class="note">
    <p><strong>Catatan:</strong></p>
    <p>• Sesuai UU ITE No. 11 Tahun 2008 Pasal 5 ayat 1, "Informasi Elektronik dan/atau Dokumen Elektronik dan/atau hasil cetaknya merupakan alat bukti hukum yang sah."</p>
    <p>• Dokumen ini dihasilkan secara otomatis oleh Sistem Kampus Quest Fakultas Teknik dan Kejuruan Undiksha dan dapat diverifikasi keasliannya melalui kode QR/nomor seri dokumen yang tertera.</p>
    <p>• Dokumen ini diunduh melalui Sistem Kampus Quest oleh <?= e($downloader['name']) ?> (<?= e($downloader['role']) ?>) pada <?= e($downloaded_at) ?> dan mengacu pada pengesahan resmi pengelola sistem serta pimpinan FTK Undiksha.</p>
</div>

<?php if ($rows): ?>
    <div class="page-break"></div>
    <h2>Lampiran 1. Dokumentasi Bukti Kerusakan (Before) dan Perbaikan (After) Sarana Prasarana</h2>
    <h3>LAPORAN DOKUMENTASI VISUAL PENANGANAN TIKET KAMPUS QUEST</h3>
    <div class="sub">Periode Pelaporan: <?= e($period) ?></div>

    <?php foreach ($rows as $i => $row): ?>
        <table class="item">
            <tr><td class="head" colspan="2">Item #<?= $i + 1 ?> | Kode Tiket: <?= e($row['ticket']) ?> | Barang: <?= e($row['item']) ?> | Lokasi: <?= e($row['building']) ?> - <?= e($row['room']) ?> (QR: <?= e($row['qr_code']) ?>)</td></tr>
            <tr>
                <td>Pelapor pertama: <?= e($row['reporter']) ?> (<?= e($row['reported_at']) ?>)</td>
                <td>Teknisi: <?= e($row['technician']) ?> (<?= e($row['resolved_at'] ?? 'Dalam pengerjaan') ?>)</td>
            </tr>
            <tr><td class="head center">KONDISI SEBELUM PERBAIKAN (BEFORE)</td><td class="head center">KONDISI SESUDAH PERBAIKAN (AFTER)</td></tr>
            <tr>
                <td class="photo"><?php if ($row['photo_before']): ?><img src="<?= e($row['photo_before']) ?>" alt="Foto sebelum perbaikan"><?php else: ?><span class="empty">Foto tidak tersedia</span><?php endif; ?></td>
                <td class="photo"><?php if ($row['photo_after']): ?><img src="<?= e($row['photo_after']) ?>" alt="Foto sesudah perbaikan"><?php else: ?><span class="empty">Belum ada foto After / masih dalam penanganan</span><?php endif; ?></td>
            </tr>
            <tr>
                <td><strong>Keluhan / Kerusakan:</strong> <?= e($row['damage']) ?></td>
                <td><strong>Tindakan Penyelesaian:</strong> <?= e($row['action']) ?></td>
            </tr>
        </table>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
