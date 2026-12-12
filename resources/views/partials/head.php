<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#F7F9FC">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> · Lapor Fasilitas Kampus</title>
<script>
    (function () {
        try {
            var stored = localStorage.getItem('lfk-theme');
            if (stored === 'dark') {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    })();
</script>
<link rel="icon" href="<?= e(asset('favicon.ico')) ?>" sizes="any">
<link rel="icon" type="image/webp" sizes="32x32" href="<?= e(asset('images/logo/favicon-32.webp')) ?>">
<link rel="icon" type="image/webp" sizes="192x192" href="<?= e(asset('images/logo/favicon-192.webp')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('images/logo/favicon-192.webp')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/app.css')) ?>">
<script type="module" src="<?= e(asset('assets/app.js')) ?>"></script>
