<?php extract(\App\Support\View::props($__props, [
    'title',
    'heading' => null,
    'subtitle' => null,
    'back' => null,
    'backLabel' => 'Kembali',
    'nav' => null,
    'codeHeading' => false,
    'dark' => false,
    'wordmark' => false,
    'wide' => false,
    'flushTop' => false,
])); ?>
<?php $showBottomNav = auth()?->role === \App\Models\User::MAHASISWA; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <?= view('partials.head', ['title' => $title] + get_defined_vars()) ?>
</head>
<body class="<?= cls(['min-h-screen flex flex-col', 'bg-camera-surface text-on-camera-surface' => $dark]) ?>">
<a href="#konten" class="skip-link">Lewati ke konten</a>
<?= component('navbar', ['active' => $nav]) ?>
<?= $hero ?? '' ?>

<main id="konten" class="<?= cls(['mx-auto flex w-full flex-1 flex-col gap-lg px-lg sm:gap-xl md:px-xl', 'pt-md sm:pt-lg' => $flushTop, 'pt-lg sm:pt-xl' => ! $flushTop, 'pb-[104px] md:pb-2xl' => $showBottomNav, 'pb-2xl' => ! $showBottomNav, 'max-w-[1280px]' => $wide, 'max-w-[760px]' => ! $wide]) ?>">
    <?php if ($back): ?>
        <a href="<?= e($back) ?>" class="link inline-flex min-h-[44px] items-center gap-sm self-start no-underline hover:underline">
            <?= icon('arrow_back', false, 'h-5 w-5') ?><?= e($backLabel) ?>
        </a>
    <?php endif; ?>
    <?php if ($heading): ?>
        <div class="flex flex-col gap-sm sm:flex-row sm:items-start sm:justify-between sm:gap-md">
            <div class="flex min-w-0 flex-col gap-xs">
                <h1 class="<?= cls(['font-code text-[20px] font-bold leading-[28px]' => $codeHeading, 'font-headline text-[22px] font-bold leading-[28px] tracking-[-0.02em] sm:text-headline' => ! $codeHeading]) ?>"><?= e($heading) ?></h1>
                <?php if ($subtitle): ?>
                    <p class="meta"><?= e($subtitle) ?></p>
                <?php endif; ?>
            </div>
            <?= $actions ?? '' ?>
        </div>
    <?php endif; ?>
    <?= component('flash', []) ?>
    <?= $slot ?>
    <?= $sticky ?? '' ?>
</main>
<?php if ($showBottomNav): ?>
    <?= component('bottom-nav', ['active' => $nav]) ?>
<?php endif; ?>
<?= component('export-reports-dialog', []) ?>
<?= $after ?? '' ?>
</body>
</html>
