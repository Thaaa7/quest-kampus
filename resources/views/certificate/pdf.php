<?php
    use App\Support\Format;
    $customLogo = public_path('images/logo-kampus.png');
    $hasCustomLogo = is_file($customLogo);
    $fallbackLogoSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="56" height="56" viewBox="0 0 56 56">'
        .'<rect x="4" y="4" width="48" height="48" rx="14" fill="#2563EB"/>'
        .'<text x="28" y="34" text-anchor="middle" font-family="DejaVu Sans, sans-serif" font-size="18" font-weight="700" fill="#FFFFFF">LF</text>'
        .'</svg>';
    $logoSrc = $hasCustomLogo ? $customLogo : 'data:image/svg+xml;base64,'.base64_encode($fallbackLogoSvg);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= e($info['name']) ?> <?= e($certificate->serial) ?></title>
<style>
    @font-face { font-family: 'Jakarta'; font-weight: 400; src: url('<?= e(resource_path('fonts/PlusJakartaSans-Regular.ttf')) ?>') format('truetype'); }
    @font-face { font-family: 'Jakarta'; font-weight: 700; src: url('<?= e(resource_path('fonts/PlusJakartaSans-Bold.ttf')) ?>') format('truetype'); }
    @page { margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Jakarta', 'DejaVu Sans', sans-serif; color: #0F172A; font-size: 13px; background: #F7F9FC; }
    .card-bg { position: absolute; top: 28px; left: 28px; right: 28px; bottom: 28px; background: #FFFFFF; border: 2px solid #2563EB; }
    .top-band { position: absolute; top: 28px; left: 28px; right: 28px; height: 8px; background: #2563EB; }
    .inner { position: absolute; top: 52px; left: 56px; right: 56px; bottom: 52px; }
    .mono { font-family: 'Jakarta', 'DejaVu Sans', sans-serif; letter-spacing: 0.02em; }
    .muted { color: #64748B; }
    .logo-img { display: inline-block; width: 48px; height: 48px; vertical-align: middle; }
    .wordmark { display: inline-block; vertical-align: middle; margin-left: 12px; font-weight: 700; font-size: 18px; color: #0F172A; }
    .serial { position: absolute; top: 14px; right: 0; font-size: 12px; color: #2563EB; font-weight: 700; }
    .body { position: absolute; top: 108px; left: 0; width: 600px; }
    .label { font-size: 12px; font-weight: 700; color: #2563EB; letter-spacing: 0.05em; text-transform: uppercase; }
    .name { font-size: 38px; font-weight: 700; line-height: 44px; margin: 8px 0 4px; color: #0F172A; }
    .facts { margin-top: 26px; border-collapse: collapse; }
    .facts td { padding: 0 22px; border-left: 1px solid #CBD5E1; font-size: 13px; }
    .facts td:first-child { padding-left: 0; border-left: 0; }
    .facts strong { display: block; font-size: 18px; margin-top: 3px; color: #0F172A; }
    .skp { margin-top: 24px; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1D4ED8; padding: 10px 14px; font-size: 12px; width: 480px; }
    .issued { position: absolute; bottom: 0; left: 0; font-size: 12px; color: #475569; }
    .qr { position: absolute; bottom: 0; right: 0; width: 210px; text-align: center; font-size: 11px; }
    .qr img { width: 118px; height: 118px; border: 1px solid #E5EAF1; padding: 4px; background: #FFFFFF; }
</style>
</head>
<body>
<div class="card-bg"></div>
<div class="top-band"></div>
<div class="inner">
    <div>
        <img src="<?= e($logoSrc) ?>" alt="Logo Layanan" class="logo-img"><span class="wordmark">Lapor Fasilitas Kampus</span>
        <span class="serial mono">No. Seri <?= e($certificate->serial) ?></span>
    </div>

    <div class="body">
        <div class="label"><?= e($info['name']) ?></div>
        <p class="muted" style="margin: 18px 0 0;">Diberikan kepada</p>
        <div class="name"><?= e($certificate->user->name) ?></div>
        <div class="muted"><span class="mono"><?= e($certificate->user->identifier) ?></span> · <?= e($certificate->user->faculty ?: 'Sivitas Akademika') ?></div>
        <p style="margin-top: 20px; font-size: 14px; line-height: 22px; color: #334155;">Atas kontribusi aktif dalam pelaporan kerusakan dan pemantauan pemeliharaan sarana prasarana melalui layanan resmi Lapor Fasilitas Kampus.</p>

        <table class="facts">
            <tr>
                <td><span class="muted">Kategori Sertifikat</span><strong><?= e($info['label'] ?? $info['name']) ?></strong></td>
                <td><span class="muted">Laporan Valid Selesai</span><strong><?= e($certificate->valid_reports) ?> Laporan</strong></td>
                <td><span class="muted">Rekomendasi Konversi</span><strong><?= e($info['skp']) ?> SKP</strong></td>
            </tr>
        </table>

        <div class="skp">Keaslian e-sertifikat ini dapat diverifikasi secara publik oleh pengurus BEM melalui pemindai QR di sudut kanan bawah.</div>
    </div>

    <div class="issued">Diterbitkan pada <?= e(Format::longDate($certificate->issued_at)) ?></div>
    <div class="qr">
        <img src="<?= e($qr) ?>" alt="QR verifikasi">
        <div style="margin-top: 5px; font-weight: 700; color: #0F172A;">Pindai untuk verifikasi</div>
        <div class="mono muted" style="font-size: 9px; margin-top: 2px;"><?= e($certificate->verifyUrl()) ?></div>
    </div>
</div>
</body>
</html>
