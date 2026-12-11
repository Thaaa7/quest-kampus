<?php extract(\App\Support\View::props($__props, ['name', 'label', 'hint' => null, 'button' => 'Ambil atau pilih foto', 'required' => true])); ?>
<?php $error = $errors->first($name); ?>
<div data-camera class="flex flex-col gap-sm">
    <span class="field-label" id="<?= e($name) ?>-label"><?= e($label) ?> <?php if ($required): ?><span class="meta">(wajib)</span><?php endif; ?></span>
    
    <input type="file" name="<?= e($name) ?>" id="<?= e($name) ?>" accept="image/*" class="sr-only" aria-labelledby="<?= e($name) ?>-label" <?php if ($hint): ?> aria-describedby="<?= e($name) ?>-hint" <?php endif; ?> tabindex="-1">
    <div data-camera-empty class="<?= cls(['flex flex-col items-center gap-lg rounded-xl border border-dashed px-lg py-xl text-center', 'border-accent bg-accent-container/40' => $error, 'border-outline bg-surface' => ! $error]) ?>">
        <?= icon('photo_camera', false, 'h-8 w-8 text-on-surface-variant') ?>
        <div class="mt-xs flex flex-wrap items-center justify-center gap-md">
            <button type="button" class="btn-secondary btn-sm" data-camera-open><?= e($button) ?></button>
            <button type="button" class="btn-ghost btn-sm" data-file-pick>Pilih dari file</button>
        </div>
    </div>
    <div data-camera-preview hidden class="flex flex-col gap-sm">
        <img alt="Pratinjau foto yang dipilih" class="aspect-[4/3] w-full rounded-xl border border-outline-variant object-cover" width="400" height="300">
        <div class="flex flex-wrap items-center gap-md pt-xs">
            <button type="button" class="btn-ghost btn-sm" data-camera-open>
                <?= icon('refresh', false, 'h-5 w-5') ?> Ambil ulang
            </button>
            <button type="button" class="btn-ghost btn-sm" data-file-pick>Ganti file</button>
        </div>
    </div>
    <?php if ($hint): ?>
        <p id="<?= e($name) ?>-hint" class="meta"><?= e($hint) ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="field-error" data-camera-error role="alert"><?= e($error) ?></p>
    <?php endif; ?>
</div>
