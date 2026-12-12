<?php extract(\App\Support\View::props($__props, ['active' => null])); ?>
<?php
    $items = [
        'beranda' => ['Beranda', 'home', route('beranda')],
        'semua' => ['Semua', 'filter_list', route('reports.index')],
        'pindai' => ['Pindai', 'qr_code_scanner', route('scan')],
        'laporan' => ['Saya', 'assignment', route('my-reports')],
        'profil' => ['Profil', 'person', route('profile')],
    ];
?>
<nav class="mx-dock md:block lg:hidden" aria-label="Navigasi bawah">
    <div class="mx-auto grid h-[68px] max-w-[720px] grid-cols-5 items-center px-xs">
        <?php foreach ($items as $key => [$label, $icon, $url]): ?>
            <?php $isCurrent = $active === $key; ?>
            <?php if ($key === 'pindai'): ?>
                <a href="<?= e($url) ?>" <?php if ($isCurrent): ?> aria-current="page" <?php endif; ?> class="-mt-7 flex flex-col items-center justify-center gap-[4px]">
                    <span class="mx-fab">
                        <?= icon($icon, (bool) $isCurrent, 'h-6 w-6') ?>
                    </span>
                    <span class="<?= cls(['font-label text-[11px] leading-none', 'font-bold text-primary' => $isCurrent, 'font-semibold text-on-surface-variant' => ! $isCurrent]) ?>"><?= e($label) ?></span>
                </a>
            <?php else: ?>
                <a href="<?= e($url) ?>" <?php if ($isCurrent): ?> aria-current="page" <?php endif; ?>
                   class="<?= cls(['flex h-full min-w-0 flex-col items-center justify-center gap-[4px] px-xs font-label text-[11px] leading-none transition-colors duration-state-change ease-state-change', 'font-bold text-primary' => $isCurrent, 'font-medium text-on-surface-variant hover:text-on-surface' => ! $isCurrent]) ?>">
                    <?= icon($icon, (bool) $isCurrent, 'h-[22px] w-[22px]') ?>
                    <span class="truncate"><?= e($label) ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</nav>
