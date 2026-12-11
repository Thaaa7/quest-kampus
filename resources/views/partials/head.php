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
<link rel="stylesheet" href="<?= e(asset('assets/app.css')) ?>">
<script type="module" src="<?= e(asset('assets/app.js')) ?>"></script>
