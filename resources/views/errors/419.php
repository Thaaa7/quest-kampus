<?php component_open('layouts.mobile', ['title' => 'Sesi berakhir', 'wordmark' => true]); ?>
    <section class="flex flex-col gap-md py-2xl">
        <span class="font-code text-code text-on-surface-variant">419</span>
        <h1 class="font-headline text-headline">Sesi formulir sudah habis</h1>
        <p class="text-body text-on-surface-variant">Halaman terlalu lama dibiarkan terbuka. Muat ulang halaman lalu kirim kembali.</p>
        <a href="<?= e(route('home')) ?>" class="btn-primary mt-sm w-full sm:w-auto sm:self-start">Kembali ke Beranda</a>
    </section>
<?php component_close(); ?>
