<?php extract(\App\Support\View::props($__props, ['user' => null, 'initials' => null, 'size' => 'md'])); ?>
<?php
    $text = $initials ?? $user?->initials() ?? '?';
    $frame = match ($user?->role) {
        \App\Models\User::ADMIN => 'border-success/35 bg-success-container text-success',
        \App\Models\User::TEKNISI => 'border-secondary/35 bg-secondary-container text-secondary',
        \App\Models\User::MAHASISWA => 'border-primary/35 bg-primary-container text-on-primary-container',
        default => 'border-outline-variant bg-surface-inset text-on-surface-variant',
    };
    $sizing = match ($size) {
        'sm' => 'h-[32px] w-[32px] text-[12px]',
        'lg' => 'h-[56px] w-[56px] text-[18px]',
        default => 'h-[40px] w-[40px] text-[14px]',
    };
?>
<span <?= $attributes->class(['relative inline-flex shrink-0 items-center justify-center rounded-full border font-label font-semibold', $frame, $sizing]) ?> aria-hidden="true">
    <?= e($text) ?>
</span>
