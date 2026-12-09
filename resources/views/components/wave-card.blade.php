@props(['tone' => 'blue', 'padding' => 'p-lg'])
@php
    $tones = [
        'red' => ['wave-red', 'wave-blob-red'],
        'amber' => ['wave-amber', 'wave-blob-amber'],
        'green' => ['wave-green', 'wave-blob-green'],
        'blue' => ['wave-blue', 'wave-blob-blue'],
    ];
    [$bgClass, $blobClass] = $tones[$tone] ?? $tones['blue'];
@endphp
<div {{ $attributes->class(['wave-card', $bgClass, $padding]) }}>
    <svg data-wave-blob class="pointer-events-none absolute -right-2 -top-2 z-0 h-12 w-16 opacity-35 sm:h-16 sm:w-20 sm:opacity-65" viewBox="0 0 120 90" fill="none" aria-hidden="true">
        <path class="{{ $blobClass }}" d="M120 0H26C35 28 60 44 86 53C103 59 114 71 120 90V0Z"/>
    </svg>
    <svg data-wave-blob class="pointer-events-none absolute -bottom-2 -right-2 z-0 h-14 w-20 opacity-40 sm:h-20 sm:w-24 sm:opacity-75" viewBox="0 0 140 100" fill="none" aria-hidden="true">
        <path class="{{ $blobClass }}" d="M140 100H24C44 69 72 52 103 42C122 36 134 20 140 0V100Z"/>
    </svg>
    {{ $slot }}
</div>
