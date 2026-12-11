<?php component_open('layouts.mobile', ['title' => 'Halaman tidak ditemukan', 'wordmark' => true]); ?>
    <section class="flex flex-col gap-md py-2xl">
        <span class="font-code text-code text-on-surface-variant">404</span>
        <h1 class="font-headline text-headline">Halaman tidak ditemukan</h1>
        <p class="text-body text-on-surface-variant">Alamat mungkin keliru, atau stiker QR ruangan ini sudah diperbarui oleh admin. Pindai ulang stiker terbaru di pintu ruangan.</p>
        <a href="<?= e(route('home')) ?>" class="btn-primary mt-sm w-full sm:w-auto sm:self-start">Kembali ke Beranda</a>
    </section>
<?php component_close(); ?>
