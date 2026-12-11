<?php extract(\App\Support\View::props($__props, ['tone' => 'blue', 'icon' => 'assignment', 'badge' => null, 'label', 'value', 'unit' => null])); ?>
<?php $isLong = mb_strlen((string) $value) > 7; ?>
<div <?= $attributes->class(['mx-card tone-'.$tone, 'flex min-w-0 flex-col gap-md p-md sm:p-lg']) ?>>
    <div class="flex items-center justify-between gap-sm">
        <span class="tone-chip h-9 w-9 sm:h-10 sm:w-10">
            <?= icon($icon, false, 'h-5 w-5') ?>
        </span>
        <?php if ($badge): ?>
            <span class="pill-muted hidden truncate py-[2px] text-[11px] sm:inline-block"><?= e($badge) ?></span>
        <?php endif; ?>
    </div>
    <div class="flex min-w-0 flex-col gap-[2px]">
        <span class="font-label text-[12px] font-medium leading-[16px] text-on-surface-variant sm:text-[13px]"><?= e($label) ?></span>
        <div class="flex flex-wrap items-baseline gap-x-xs">
            <span class="<?= cls(['font-code font-bold tracking-[-0.02em] text-on-surface tabular-nums break-words', 'text-[17px] leading-[23px] sm:text-[22px] sm:leading-[28px]' => $isLong, 'text-[22px] leading-[28px] sm:text-[28px] sm:leading-[34px]' => ! $isLong]) ?>"><?= e($value) ?></span>
            <?php if ($unit): ?>
                <span class="font-label text-[12px] font-medium text-on-surface-variant"><?= e($unit) ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>
