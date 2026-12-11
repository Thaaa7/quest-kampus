<?php
    // Nomor halaman: awal, akhir, dan dua halaman di sekitar halaman aktif; sisanya "...".
    $last = $paginator->lastPage();
    $current = $paginator->currentPage();
    $elements = [];
    $run = [];
    for ($p = 1; $p <= $last; $p++) {
        if ($p <= 2 || $p > $last - 2 || abs($p - $current) <= 2) {
            $run[$p] = $paginator->url($p);
        } elseif ($run) {
            $elements[] = $run;
            $elements[] = '...';
            $run = [];
        }
    }
    if ($run) {
        $elements[] = $run;
    }
?>
<?php if ($paginator->hasPages()): ?>
    <nav role="navigation" aria-label="<?= 'Navigasi halaman' ?>" class="flex flex-col gap-sm pt-xs">
        <div class="flex items-center justify-between gap-sm sm:hidden">
            <?php if ($paginator->onFirstPage()): ?>
                <span class="mx-pill cursor-not-allowed opacity-45">Sebelumnya</span>
            <?php else: ?>
                <a href="<?= e($paginator->previousPageUrl()) ?>" rel="prev" class="mx-pill hover:border-primary">Sebelumnya</a>
            <?php endif; ?>

            <?php if ($paginator->hasMorePages()): ?>
                <a href="<?= e($paginator->nextPageUrl()) ?>" rel="next" class="mx-pill hover:border-primary">Berikutnya</a>
            <?php else: ?>
                <span class="mx-pill cursor-not-allowed opacity-45">Berikutnya</span>
            <?php endif; ?>
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-md">
            <p class="meta">
                Menampilkan
                <?php if ($paginator->firstItem()): ?>
                    <span class="font-semibold text-on-surface"><?= e($paginator->firstItem()) ?></span>
                    sampai
                    <span class="font-semibold text-on-surface"><?= e($paginator->lastItem()) ?></span>
                <?php else: ?>
                    <span class="font-semibold text-on-surface"><?= e(count($paginator)) ?></span>
                <?php endif; ?>
                dari
                <span class="font-semibold text-on-surface"><?= e($paginator->total()) ?></span>
                data
            </p>

            <div class="flex flex-wrap items-center gap-xs">
                <?php if ($paginator->onFirstPage()): ?>
                    <span aria-disabled="true" aria-label="Halaman sebelumnya" class="mx-pill cursor-not-allowed px-sm opacity-45">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                <?php else: ?>
                    <a href="<?= e($paginator->previousPageUrl()) ?>" rel="prev" aria-label="Halaman sebelumnya" class="mx-pill px-sm hover:border-primary">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                <?php endif; ?>

                <?php foreach ($elements as $element): ?>
                    <?php if (is_string($element)): ?>
                        <span aria-disabled="true" class="mx-pill cursor-default opacity-60"><?= e($element) ?></span>
                    <?php endif; ?>

                    <?php if (is_array($element)): ?>
                        <?php foreach ($element as $page => $url): ?>
                            <?php if ($page == $paginator->currentPage()): ?>
                                <span aria-current="page" class="mx-pill mx-pill-active cursor-default"><?= e($page) ?></span>
                            <?php else: ?>
                                <a href="<?= e($url) ?>" class="mx-pill hover:border-primary" aria-label="<?= 'Halaman '.e($page) ?>"><?= e($page) ?></a>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($paginator->hasMorePages()): ?>
                    <a href="<?= e($paginator->nextPageUrl()) ?>" rel="next" aria-label="Halaman berikutnya" class="mx-pill px-sm hover:border-primary">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                <?php else: ?>
                    <span aria-disabled="true" aria-label="Halaman berikutnya" class="mx-pill cursor-not-allowed px-sm opacity-45">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </nav>
<?php endif; ?>
