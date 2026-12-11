
<?php $val = fn ($key, $default = null) => $bag->any() || $errors->getBag('default')->any() ? old($key, $default) : $default; ?>
<div class="flex flex-col gap-xs">
    <label for="building_id" class="field-label">Gedung</label>
    <select id="building_id" name="building_id" required class="<?= cls(['input', 'input-error' => $bag->has('building_id')]) ?>">
        <?php foreach ($buildings as $b): ?>
            <option value="<?= e($b->id) ?>" <?= ((string) $val('building_id', $selectedBuilding) === (string) $b->id) ? 'selected' : '' ?>><?= e($b->name) ?></option>
        <?php endforeach; ?>
    </select>
    <?php if ($bag->has('building_id')): ?><p class="field-error"><?= e($bag->first('building_id')) ?></p><?php endif; ?>
</div>
<div class="grid gap-md sm:grid-cols-[1fr_120px]">
    <div class="flex flex-col gap-xs">
        <label for="code" class="field-label">Kode ruangan</label>
        <input id="code" name="code" value="<?= e($val('code', $room?->code)) ?>" maxlength="20" required placeholder="Contoh: FTK.C.2.03.L" class="<?= cls(['input font-code uppercase', 'input-error' => $bag->has('code')]) ?>">
        <?php if ($bag->has('code')): ?><p class="field-error" role="alert"><?= e($bag->first('code')) ?></p><?php endif; ?>
    </div>
    <div class="flex flex-col gap-xs">
        <label for="floor" class="field-label">Lantai <span class="meta">(kosongkan bila tidak tahu)</span></label>
        <input id="floor" name="floor" type="number" min="0" max="50" value="<?= e($val('floor', $room?->floor)) ?>" class="<?= cls(['input font-code', 'input-error' => $bag->has('floor')]) ?>">
        <?php if ($bag->has('floor')): ?><p class="field-error"><?= e($bag->first('floor')) ?></p><?php endif; ?>
    </div>
</div>
<div class="flex flex-col gap-xs">
    <label for="name" class="field-label">Nama ruangan</label>
    <input id="name" name="name" value="<?= e($val('name', $room?->name)) ?>" maxlength="100" required placeholder="Contoh: Lab Komputer Dasar" class="<?= cls(['input', 'input-error' => $bag->has('name')]) ?>">
    <?php if ($bag->has('name')): ?><p class="field-error"><?= e($bag->first('name')) ?></p><?php endif; ?>
</div>
