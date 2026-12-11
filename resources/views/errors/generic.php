<?php component_open('layouts.mobile', ['title' => 'Terjadi kesalahan', 'wordmark' => true]); ?>
    <section class="flex flex-col gap-md py-2xl">
        <span class="font-code text-code text-on-surface-variant"><?= e($status) ?></span>
        <h1 class="font-headline text-headline">Terjadi kesalahan</h1>
        <p class="text-body text-on-surface-variant"><?= e($message ?: 'Permintaan tidak dapat diproses.') ?></p>
        <a href="<?= e(route('home')) ?>" class="btn-primary mt-sm w-full sm:w-auto sm:self-start">Kembali ke Beranda</a>
    </section>
<?php component_close(); ?>
