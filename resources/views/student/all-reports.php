<?php
    use App\Models\Report;
    $statusOptions = [
        null => ['Semua', $counts['semua']],
        Report::MENUNGGU => ['Menunggu', $counts[Report::MENUNGGU]],
        Report::SEDANG_DIKERJAKAN => ['Dikerjakan', $counts[Report::SEDANG_DIKERJAKAN]],
        Report::SELESAI => ['Selesai', $counts[Report::SELESAI]],
    ];
?>
<?php component_open('layouts.mobile', ['title' => 'Semua Laporan Kampus', 'nav' => 'semua', 'wide' => true, 'flush-top' => true]); ?>
    <?php slot('hero'); ?>
        <section class="mx-header pb-lg pt-lg" aria-label="Pencarian laporan kampus">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto flex max-w-[1280px] flex-col gap-md px-lg md:px-xl">
                <div class="flex flex-wrap items-start justify-between gap-sm">
                    <div class="min-w-0">
                        <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Semua Laporan Kampus</h1>
                        <p class="mt-[2px] font-caption text-[13px] text-white/80">Daftar transparan laporan fasilitas lintas gedung dan ruangan</p>
                    </div>
                    <button type="button" data-dialog-open="export-reports-dialog" class="btn-brand-ghost btn-sm shrink-0">
                        <?= icon('download', false, 'h-4 w-4') ?> Unduh Rekap
                    </button>
                </div>

                <form method="GET" action="<?= e(route('reports.index')) ?>" class="flex items-center gap-xs rounded-xl bg-surface p-xs pl-md text-on-surface shadow-md">
                    <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
                    <?php if ($building): ?><input type="hidden" name="gedung" value="<?= e($building) ?>"><?php endif; ?>
                    <?php if ($category): ?><input type="hidden" name="kategori" value="<?= e($category) ?>"><?php endif; ?>
                    <?php if ($priority): ?><input type="hidden" name="prioritas" value="<?= e($priority) ?>"><?php endif; ?>
                    <label for="search-all" class="sr-only">Cari laporan</label>
                    <?= icon('search', false, 'h-5 w-5 shrink-0 text-on-surface-variant') ?>
                    <input id="search-all" type="search" name="q" value="<?= e($search) ?>" placeholder="Cari ruangan, gedung, atau deskripsi..."
                           class="min-h-[40px] min-w-0 flex-1 border-0 bg-transparent px-xs py-xs font-body text-[14px] text-on-surface placeholder:text-on-surface-variant/80 focus:outline-none focus:ring-0">
                    <button type="submit" class="btn-primary btn-sm shrink-0 rounded-lg">Cari</button>
                </form>
            </div>
        </section>
    <?php endslot(); ?>

    
    <div class="no-scrollbar flex gap-sm overflow-x-auto pb-xs" role="group" aria-label="Filter status laporan">
        <?php foreach ($statusOptions as $key => [$label, $count]): ?>
            <?php $activeChip = $status === $key; ?>
            <a href="<?= e(route('reports.index', array_filter(['q' => $search ?: null, 'gedung' => $building, 'kategori' => $category, 'prioritas' => $priority, 'status' => $key]))) ?>"
               class="<?= cls(['mx-pill', 'mx-pill-active' => $activeChip]) ?>">
                <span><?= e($label) ?></span>
                <span class="font-code text-[11px] opacity-80"><?= e($count) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    
    <form method="GET" action="<?= e(route('reports.index')) ?>" class="mx-card grid gap-sm p-md sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
        <?php if ($search !== ''): ?><input type="hidden" name="q" value="<?= e($search) ?>"><?php endif; ?>
        <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <select name="gedung" aria-label="Filter gedung" class="input py-[8px] text-[13px]">
            <option value="">Semua Gedung</option>
            <?php foreach ($buildings as $b): ?>
                <option value="<?= e($b->id) ?>" <?= ($building === $b->id) ? 'selected' : '' ?>><?= e($b->name) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="kategori" aria-label="Filter kategori" class="input py-[8px] text-[13px]">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $k => $cat): ?>
                <option value="<?= e($k) ?>" <?= ($category === $k) ? 'selected' : '' ?>><?= e($cat['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="prioritas" aria-label="Filter prioritas" class="input py-[8px] text-[13px]">
            <option value="">Semua Prioritas</option>
            <option value="mendesak" <?= ($priority === 'mendesak') ? 'selected' : '' ?>>Mendesak</option>
            <option value="normal" <?= ($priority === 'normal') ? 'selected' : '' ?>>Normal</option>
        </select>
        <div class="flex items-center gap-sm sm:col-span-2 lg:col-span-1">
            <button type="submit" class="btn-secondary btn-sm flex-1 lg:flex-none">Terapkan</button>
            <?php if ($search !== '' || $building || $category || $status || $priority): ?>
                <a href="<?= e(route('reports.index')) ?>" class="btn-ghost btn-sm">Reset Filter</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (count($reports) === 0): ?>
        <div class="mx-card flex flex-col items-center gap-md px-lg py-2xl text-center">
            <span class="flex h-20 w-20 items-center justify-center rounded-full bg-surface-inset text-on-surface-variant/60" aria-hidden="true">
                <?= icon('assignment', false, 'h-10 w-10') ?>
            </span>
            <div class="flex flex-col gap-xs">
                <p class="font-title text-title text-on-surface">Tidak ada laporan ditemukan</p>
                <p class="meta max-w-[42ch]">Ubah filter pencarian atau pindai QR ruangan untuk membuat laporan baru.</p>
            </div>
            <?php if ($search !== '' || $building || $category || $status || $priority): ?>
                <a href="<?= e(route('reports.index')) ?>" class="mx-cta mt-xs w-full max-w-[280px]">Reset Pencarian</a>
            <?php else: ?>
                <a href="<?= e(route('report.direct.create')) ?>" class="mx-cta mt-xs w-full max-w-[280px]">Buat Laporan Baru</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="flex flex-col gap-sm">
            <?php foreach ($reports as $report): ?>
                <?= component('timeline-report-card', ['report' => $report]) ?>
            <?php endforeach; ?>
        </div>
        <div class="pt-sm">
            <?= e($reports->links()) ?>
        </div>
    <?php endif; ?>
<?php component_close(); ?>
