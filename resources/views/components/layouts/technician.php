<?php extract(\App\Support\View::props($__props, ['title', 'active' => 'antrean', 'flushTop' => false])); ?>
<?php
    $user = auth();
    $links = [
        'antrean' => ['Antrean Masalah', 'assignment', route('technician.queue')],
        'dikerjakan' => ['Sedang Dikerjakan', 'handyman', route('technician.queue', ['tab' => \App\Models\Report::SEDANG_DIKERJAKAN])],
        'selesai' => ['Riwayat Selesai', 'check_circle', route('technician.queue', ['tab' => \App\Models\Report::SELESAI])],
        'ditolak' => ['Laporan Bodong', 'cancel', route('technician.queue', ['tab' => \App\Models\Report::DITOLAK])],
        'denah' => ['Denah Ruangan', 'qr_code_scanner', route('technician.floorplans.index')],
    ];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?= view('partials.head', ['title' => $title] + get_defined_vars()) ?>
</head>
<body class="min-h-screen bg-background text-on-surface">
<a href="#konten" class="skip-link">Lewati ke konten</a>

<div class="flex min-h-screen">
    
    <aside class="sticky top-0 hidden h-screen w-[240px] shrink-0 flex-col border-r border-outline-variant bg-sidebar p-lg lg:flex">
        <a href="<?= e(route('technician.queue')) ?>" class="flex items-center gap-sm px-xs pb-lg">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-primary font-code text-[13px] font-bold text-on-primary shadow-sm">LF</span>
            <div class="flex flex-col leading-tight">
                <span class="font-headline text-[15px] font-bold text-on-surface">Lapor Fasilitas</span>
                <span class="font-caption text-[11px] font-medium text-on-surface-variant">Panel Teknisi Sarpras</span>
            </div>
        </a>

        <p class="px-md pb-xs font-label text-[11px] font-semibold uppercase tracking-[0.06em] text-on-surface-variant/80">Menu</p>
        <nav class="flex flex-1 flex-col gap-xs overflow-y-auto" aria-label="Navigasi teknisi">
            <?php foreach ($links as $key => [$label, $icon, $url]): ?>
                <?php $isCurrent = $active === $key; ?>
                <a href="<?= e($url) ?>" <?php if ($isCurrent): ?> aria-current="page" <?php endif; ?>
                   class="<?= cls(['flex min-h-[44px] items-center gap-sm rounded-xl px-md font-label text-[13px] transition-colors', 'bg-primary font-semibold text-on-primary shadow-sm' => $isCurrent, 'font-medium text-on-surface-variant hover:bg-surface hover:text-on-surface' => ! $isCurrent]) ?>">
                    <?= icon($icon, (bool) $isCurrent, 'h-5 w-5') ?>
                    <span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="border-t border-outline-variant pt-md flex flex-col gap-sm">
            <div class="flex items-center gap-sm rounded-xl border border-outline-variant bg-surface p-sm">
                <?= component('avatar', ['user' => $user, 'size' => 'sm']) ?>
                <div class="min-w-0 leading-tight">
                    <span class="block truncate font-label text-[12px] font-semibold text-on-surface"><?= e($user->name) ?></span>
                    <span class="block font-code text-[11px] text-on-surface-variant"><?= e($user->identifier) ?></span>
                </div>
            </div>
            <form method="POST" action="<?= e(route('logout')) ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn-ghost w-full justify-start btn-sm text-on-surface-variant hover:bg-accent-container/60 hover:text-accent">
                    <?= icon('logout', false, 'h-4 w-4') ?> Keluar Sesi
                </button>
            </form>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        
        <header class="sticky top-0 z-30 flex h-[64px] items-center justify-between gap-md border-b border-outline-variant bg-surface/95 px-lg backdrop-blur lg:px-xl">
            <div class="flex items-center gap-sm lg:hidden">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary font-code text-[12px] font-bold text-on-primary">LF</span>
                <span class="font-headline text-[15px] font-semibold">Teknisi</span>
            </div>

            <form method="GET" action="<?= e(route('technician.queue')) ?>" class="hidden max-w-[360px] flex-1 md:block">
                <div class="relative">
                    <?= icon('search', false, 'pointer-events-none absolute left-md top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant') ?>
                    <input type="search" name="q" value="<?= e(request('q')) ?>" placeholder="Cari nomor LP, ruangan, atau masalah..." class="input py-[7px] pl-[38px] text-[13px]">
                </div>
            </form>

            <div class="ml-auto flex items-center gap-sm">
                <button type="button" class="btn-secondary btn-sm px-sm" data-theme-toggle aria-pressed="false" aria-label="Ganti mode warna">
                    <svg data-theme-dark class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg data-theme-light hidden class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
                    <span data-theme-label class="hidden sm:inline text-[12px]">Dark</span>
                </button>
                <div class="hidden items-center gap-sm sm:flex">
                    <div class="text-right leading-tight">
                        <span class="block font-label text-[13px] font-semibold text-on-surface"><?= e($user->name) ?></span>
                        <span class="block font-code text-[11px] text-on-surface-variant"><?= e($user->identifier) ?></span>
                    </div>
                    <?= component('avatar', ['user' => $user, 'size' => 'sm']) ?>
                </div>
                <details class="lg:hidden" data-menu>
                    <summary class="btn-secondary btn-sm list-none [&::-webkit-details-marker]:hidden">
                        <?= icon('menu', false, 'h-5 w-5') ?> Menu
                    </summary>
                    <div class="absolute inset-x-0 top-full border-b border-outline-variant bg-surface px-lg pb-lg pt-sm shadow-lg">
                        <nav class="flex flex-col" aria-label="Menu teknisi">
                            <?php foreach ($links as $key => [$label, $icon, $url]): ?>
                                <a href="<?= e($url) ?>" class="flex min-h-[44px] items-center justify-between gap-sm border-b border-outline-variant py-xs font-label text-label">
                                    <span class="flex items-center gap-sm">
                                        <?= icon($icon, false, 'h-5 w-5 shrink-0 text-on-surface-variant') ?>
                                        <span><?= e($label) ?></span>
                                    </span>
                                    <svg class="h-4 w-4 shrink-0 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                </a>
                            <?php endforeach; ?>
                        </nav>
                        <form method="POST" action="<?= e(route('logout')) ?>" class="mt-lg">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn-secondary btn-sm w-full">Keluar</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>
        <?= $hero ?? '' ?>

        <main id="konten" class="<?= cls(['mx-auto flex w-full max-w-[1280px] flex-1 flex-col gap-lg px-lg sm:gap-xl lg:px-xl', 'pt-lg pb-lg sm:pt-xl sm:pb-xl' => $flushTop, 'py-lg sm:py-xl' => ! $flushTop]) ?>">
            <?= component('flash', []) ?>
            <?= $slot ?>
        </main>
    </div>
</div>
<?= component('export-reports-dialog', []) ?>
<?= $after ?? '' ?>
</body>
</html>
