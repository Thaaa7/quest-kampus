<?php
    use App\Models\User;
?>
<?php component_open('layouts.admin', ['title' => 'Ubah Akun '.$target->identifier, 'active' => 'users']); ?>
    <a href="<?= e(route('admin.users.index')) ?>" class="link inline-flex min-h-[44px] items-center gap-sm self-start no-underline hover:underline">
        <?= icon('arrow_back', false, 'h-5 w-5') ?> Kembali ke Manajemen Akun
    </a>

    <div class="flex flex-wrap items-center justify-between gap-md">
        <div>
            <h1 class="font-headline text-headline">Ubah Akun Pengguna</h1>
            <p class="meta"><?= e($target->name) ?> · <span class="font-code"><?= e($target->identifier) ?></span></p>
        </div>
        <?= component('stamp', ['status' => $target->is_active ? 'aktif' : 'nonaktif', 'size' => 'lg']) ?>
    </div>

    <form method="POST" action="<?= e(route('admin.users.update', $target)) ?>" class="mx-card flex max-w-[600px] flex-col gap-lg p-lg sm:p-xl" data-submitting="Menyimpan perubahan…">
        <?= csrf_field() ?>
        <?= method_field('PUT') ?>
        <div class="flex flex-col gap-xs">
            <label for="name" class="field-label">Nama lengkap</label>
            <input id="name" name="name" value="<?= e(old('name', $target->name)) ?>" required maxlength="120" class="<?= cls(['input', 'input-error' => $errors->has('name')]) ?>">
            <?php if ($errors->has('name')): $message = $errors->first('name'); ?><p class="field-error"><?= e($message) ?></p><?php endif; ?>
        </div>
        <div class="grid gap-md sm:grid-cols-2">
            <div class="flex flex-col gap-xs">
                <label for="identifier" class="field-label">NIM / NIP</label>
                <input id="identifier" name="identifier" value="<?= e(old('identifier', $target->identifier)) ?>" required maxlength="30" class="<?= cls(['input font-code uppercase', 'input-error' => $errors->has('identifier')]) ?>">
                <?php if ($errors->has('identifier')): $message = $errors->first('identifier'); ?><p class="field-error"><?= e($message) ?></p><?php endif; ?>
            </div>
            <div class="flex flex-col gap-xs">
                <label for="role" class="field-label">Peran</label>
                <select id="role" name="role" required class="<?= cls(['input', 'input-error' => $errors->has('role')]) ?>">
                    <?php foreach ($roles as $rKey => $rLabel): ?>
                        <option value="<?= e($rKey) ?>" <?= (old('role', $target->role) === $rKey) ? 'selected' : '' ?>><?= e($rLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($errors->has('role')): $message = $errors->first('role'); ?><p class="field-error"><?= e($message) ?></p><?php endif; ?>
            </div>
        </div>
        <div class="flex flex-col gap-xs">
            <label for="faculty" class="field-label">Fakultas / Unit</label>
            <input id="faculty" name="faculty" value="<?= e(old('faculty', $target->faculty)) ?>" maxlength="120" class="<?= cls(['input', 'input-error' => $errors->has('faculty')]) ?>">
            <?php if ($errors->has('faculty')): $message = $errors->first('faculty'); ?><p class="field-error"><?= e($message) ?></p><?php endif; ?>
        </div>

        <div class="panel flex flex-col gap-md p-lg">
            <div>
                <h2 class="field-label font-semibold">Reset Kata Sandi (Opsional)</h2>
                <p class="meta">Kosongkan kedua kolom di bawah jika tidak ingin mengubah kata sandi pengguna.</p>
            </div>
            <div class="grid gap-md sm:grid-cols-2">
                <div class="flex flex-col gap-xs">
                    <label for="password" class="field-label">Kata sandi baru</label>
                    <input id="password" type="password" name="password" minlength="8" class="<?= cls(['input', 'input-error' => $errors->has('password')]) ?>">
                    <?php if ($errors->has('password')): $message = $errors->first('password'); ?><p class="field-error"><?= e($message) ?></p><?php endif; ?>
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="password_confirmation" class="field-label">Konfirmasi kata sandi baru</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" class="input">
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-sm pt-sm">
            <a href="<?= e(route('admin.users.index')) ?>" class="btn-secondary">Batal</a>
            <button type="submit" class="mx-cta">Simpan Perubahan</button>
        </div>
    </form>
<?php component_close(); ?>
