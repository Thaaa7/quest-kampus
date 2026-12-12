<?php if (auth()): ?>
<?php
    $exportUser = auth();
    $isStaff = $exportUser->hasRole(\App\Models\User::ADMIN) || $exportUser->hasRole(\App\Models\User::TEKNISI);
    $exportBuildings = \App\Models\Building::all('name');
    $exportCategories = \App\Support\Categories::ALL;
?>
<dialog id="export-reports-dialog" class="dialog" aria-labelledby="export-reports-title">
    <div class="flex flex-col gap-md p-lg sm:p-xl">
        <div class="flex items-start justify-between gap-md">
            <div class="flex items-start gap-sm">
                <span class="tone-chip tone-blue mt-[2px]">
                    <?= icon('download', false, 'h-5 w-5') ?>
                </span>
                <div>
                    <h2 id="export-reports-title" class="font-headline text-[18px] font-bold leading-snug text-on-surface">
                        Unduh Rekapitulasi Laporan
                    </h2>
                    <p class="mt-[2px] font-caption text-[13px] text-on-surface-variant">
                        Pilih periode, cakupan status, gedung, atau kategori sebelum mengunduh berkas lengkap.
                    </p>
                </div>
            </div>
            <button type="button" class="btn-icon -mr-sm -mt-sm shrink-0" data-dialog-close aria-label="Tutup dialog">
                <?= icon('close', false, 'h-5 w-5') ?>
            </button>
        </div>

        <div class="rounded-xl border border-outline-variant bg-surface-inset p-md text-[12px] leading-[18px] text-on-surface-variant">
            Dokumen memuat ringkasan eksekutif &amp; kinerja penanganan, rekap kondisi per gedung &amp; kategori kerusakan, daftar ruangan terdampak, serta rincian lengkap laporan yang <strong>belum diperbaiki</strong> dan <strong>sudah diperbaiki</strong><?php if ($isStaff): ?><span> beserta laporan <strong>ditolak / tidak valid</strong> &amp; audit lapangan</span><?php endif; ?>.
        </div>

        <form method="GET" action="<?= e(route('reports.export.pdf')) ?>" class="flex flex-col gap-md">
            <div class="grid gap-sm sm:grid-cols-2">
                <div class="flex flex-col gap-xs">
                    <label for="export-periode" class="field-label">Periode Waktu</label>
                    <select id="export-periode" name="periode" class="input py-[8px] text-[13px]">
                        <option value="semua" selected>Semua Waktu (Lengkap)</option>
                        <option value="7">7 Hari Terakhir</option>
                        <option value="30">30 Hari Terakhir</option>
                        <option value="90">90 Hari Terakhir</option>
                    </select>
                </div>

                <div class="flex flex-col gap-xs">
                    <label for="export-cakupan" class="field-label">Cakupan Status</label>
                    <select id="export-cakupan" name="cakupan" class="input py-[8px] text-[13px]">
                        <option value="semua" selected>Semua (Belum &amp; Sudah Diperbaiki)</option>
                        <option value="belum">Belum Diperbaiki (Aktif)</option>
                        <option value="selesai">Sudah Diperbaiki (Selesai)</option>
                        <?php if ($isStaff): ?>
                            <option value="ditolak">Ditolak / Tidak Valid (Bodong)</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="flex flex-col gap-xs">
                    <label for="export-gedung" class="field-label">Gedung</label>
                    <select id="export-gedung" name="gedung" class="input py-[8px] text-[13px]">
                        <option value="">Semua Gedung</option>
                        <?php foreach ($exportBuildings as $b): ?>
                            <option value="<?= e($b->id) ?>"><?= e($b->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="flex flex-col gap-xs">
                    <label for="export-kategori" class="field-label">Kategori Kerusakan</label>
                    <select id="export-kategori" name="kategori" class="input py-[8px] text-[13px]">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($exportCategories as $key => $cat): ?>
                            <option value="<?= e($key) ?>"><?= e($cat['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="flex flex-col gap-sm pt-xs sm:flex-row">
                <button type="submit" formaction="<?= e(route('reports.export.pdf')) ?>" class="mx-cta flex-1">
                    <?= icon('download', false, 'h-4 w-4') ?> Unduh PDF Lengkap
                </button>
                <button type="submit" formaction="<?= e(route('reports.export.csv')) ?>" class="btn-secondary flex-1">
                    <?= icon('assignment', false, 'h-4 w-4') ?> Unduh CSV (Excel)
                </button>
            </div>
            <button type="submit" formaction="<?= e(route('reports.export.letter')) ?>" class="btn-secondary w-full">
                <?= icon('print', false, 'h-4 w-4') ?> Unduh Surat Resmi Berkop (PDF)
            </button>
        </form>
    </div>
</dialog>
<?php endif; ?>
