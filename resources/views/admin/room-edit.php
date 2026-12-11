<?php component_open('layouts.admin', ['title' => 'Ubah '.$room->code, 'active' => 'rooms']); ?>
    <a href="<?= e(route('admin.rooms', ['gedung' => $room->building_id, 'ruang' => $room->id])) ?>" class="link inline-flex min-h-[44px] items-center gap-sm self-start no-underline hover:underline">
        <?= icon('arrow_back', false, 'h-5 w-5') ?> Kembali ke Daftar Ruangan
    </a>
    <h1 class="font-headline text-headline">Ubah Ruangan <?= e($room->code) ?></h1>
    <form method="POST" action="<?= e(route('admin.rooms.update', $room)) ?>" class="mx-card flex max-w-[560px] flex-col gap-lg p-lg sm:p-xl">
        <?= csrf_field() ?>
        <?= method_field('PUT') ?>
        <?= view('admin.partials.room-fields', ['bag' => $errors, 'room' => $room, 'selectedBuilding' => $room->building_id] + get_defined_vars()) ?>
        <label class="flex items-start gap-sm rounded-xl border border-accent/35 bg-accent-container/40 p-md font-label text-label">
            <input type="checkbox" name="reset_token" value="1" class="mt-[2px] h-5 w-5 rounded-sm border-outline text-accent focus:ring-accent">
            <span class="flex flex-col gap-xs">
                <span class="font-semibold text-on-surface">Buat Ulang QR (Reset Token)</span>
                <span class="meta">Stiker QR lama otomatis tidak berlaku dan status cetak direset. Gunakan bila stiker rusak, hilang, atau disalahgunakan.</span>
            </span>
        </label>
        <div class="flex justify-end gap-sm pt-sm">
            <a href="<?= e(route('admin.rooms', ['gedung' => $room->building_id])) ?>" class="btn-secondary btn-sm">Batal</a>
            <button type="submit" class="mx-cta btn-sm">Simpan Perubahan</button>
        </div>
    </form>
<?php component_close(); ?>
