<?php extract(\App\Support\View::props($__props, ['value', 'max' => 10, 'color' => 'bg-primary', 'label'])); ?>
<div <?= $attributes->class('grid gap-[3px]') ?> style="grid-template-columns: repeat(<?= e($max) ?>, minmax(0, 1fr))" role="img" aria-label="<?= e($label) ?>">
    <?php for ($i = 0; $i < $max; $i++): ?>
        <span class="<?= cls(['h-[6px] rounded-[2px]', $i < min($value, $max) ? $color : 'bg-meter-empty']) ?>"></span>
    <?php endfor; ?>
</div>