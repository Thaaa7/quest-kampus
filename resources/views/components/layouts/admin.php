<?php extract(\App\Support\View::props($__props, ['title', 'active' => 'stats', 'flushTop' => false])); ?>
<?php
    $user = auth();
    $flaggedCount = \App\Models\Report::count("status = 'ditolak'")
        + \App\Models\Report::count(\App\Models\Report::OPEN.' AND flagged_at IS NOT NULL');
    $links = [
        'stats' => ['Statistik', 'bar_chart', route('admin.stats'), 0],
        'reports' => ['Audit Laporan', 'flag', route('admin.reports'), $flaggedCount],
        'users' => ['Akun Pengguna', 'groups', route('admin.users.index'), 0],
        'buildings' => ['Gedung', 'meeting_room', route('admin.buildings.index'), 0],
        'rooms' => ['Ruangan & QR', 'qr_code_2', route('admin.rooms'), 0],
        'floorplans' => ['Denah QR', 'qr_code_scanner', route('admin.floorplans.index'), 0],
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
        <a href="<?= e(route('admin.stats')) ?>" class="flex items-center gap-sm px-xs pb-lg">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-primary font-code text-[13px] font-bold text-on-primary shadow-sm">LF</span>
            <div class="flex flex-col leading-tight">
                <span class="font-headline text-[15px] font-bold text-on-surface">Lapor Fasilitas</span>
                <span class="font-caption text-[11px] font-medium text-on-surface-variant">Panel Admin Kampus</span>
            </div>
        </a>

        <p class="px-md pb-xs font-label text-[11px] font-semibold uppercase tracking-[0.06em] text-on-surface-variant/80">Menu</p>
        <nav class="flex flex-1 flex-col gap-xs overflow-y-auto" aria-label="Navigasi admin">
            <?php foreach ($links as $key => [$label, $icon, $url, $badge]): ?>
                <?php $isCurrent = $active === $key; ?>
                <a href="<?= e($url) ?>" <?php if ($isCurrent): ?> aria-current="page" <?php endif; ?>
                   class="<?= cls(['flex min-h-[44px] items-center justify-between gap-sm rounded-xl px-md font-label text-[13px] transition-colors', 'bg-primary font-semibold text-on-primary shadow-sm' => $isCurrent, 'font-medium text-on-surface-variant hover:bg-surface hover:text-on-surface' => ! $isCurrent]) ?>">
                    <span class="flex items-center gap-sm">
                        <?= icon($icon, (bool) $isCurrent, 'h-5 w-5') ?>
                        <span><?= e($label) ?></span>
                    </span>
                    <?php if ($badge > 0): ?>
                        <span class="<?= cls(['rounded-full px-sm py-[1px] font-code text-[11px] font-semibold', 'bg-black/15 text-on-primary' => $isCurrent, 'bg-accent-container text-on-accent-container' => ! $isCurrent]) ?>"><?= e($badge) ?></span>
                    <?php endif; ?>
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
                <span class="font-headline text-[15px] font-semibold">Admin</span>
            </div>

            <div class="hidden items-center gap-sm md:flex">
                <span class="font-code text-[12px] text-on-surface-variant">Panel Pengelolaan Sarana Prasarana FTK</span>
            </div>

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
                        <nav class="flex flex-col" aria-label="Menu admin">
                            <?php foreach ($links as $key => [$label, $icon, $url, $badge]): ?>
                                <a href="<?= e($url) ?>" class="flex min-h-[44px] items-center justify-between gap-sm border-b border-outline-variant py-xs font-label text-label">
                                    <span class="flex items-center gap-sm">
                                        <?= icon($icon, false, 'h-5 w-5 shrink-0 text-on-surface-variant') ?>
                                        <span><?= e($label) ?></span>
                                    </span>
                                    <span class="flex items-center gap-xs">
                                        <?php if ($badge > 0): ?>
                                            <span class="rounded-full bg-accent-container px-sm py-[1px] font-code text-[11px] text-on-accent-container"><?= e($badge) ?></span>
                                        <?php endif; ?>
                                        <svg class="h-4 w-4 shrink-0 text-on-surface-variant" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                    </span>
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
