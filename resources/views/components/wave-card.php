<?php extract(\App\Support\View::props($__props, ['tone' => 'blue', 'padding' => 'p-lg'])); ?>
<?php
    $tones = [
        'red' => 'wave-red',
        'amber' => 'wave-amber',
        'green' => 'wave-green',
        'blue' => 'wave-blue',
        'brand' => 'wave-brand',
    ];
    $toneClass = $tones[$tone] ?? $tones['blue'];
?>
<div <?= $attributes->class(['wave-card', $toneClass, $padding]) ?>>
    <svg data-wave-blob class="pointer-events-none absolute -right-2 -top-2 z-0 h-14 w-20 sm:h-20 sm:w-28" viewBox="0 0 120 90" fill="none" aria-hidden="true">
        <path d="M120 0H26C35 28 60 44 86 53C103 59 114 71 120 90V0Z"/>
    </svg>
    <svg data-wave-blob class="pointer-events-none absolute -bottom-2 -right-2 z-0 h-16 w-24 sm:h-24 sm:w-32" viewBox="0 0 140 100" fill="none" aria-hidden="true">
        <path d="M140 100H24C44 69 72 52 103 42C122 36 134 20 140 0V100Z"/>
    </svg>
    <?= $slot ?>
</div>
