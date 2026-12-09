@props(['tone' => 'blue', 'icon' => 'assignment', 'badge' => null, 'label', 'value', 'unit' => null])
<x-wave-card :tone="$tone" padding="p-lg" {{ $attributes->class(['flex flex-col justify-between gap-md min-h-[132px]']) }}>
    <div class="flex items-center justify-between gap-sm">
        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-outline-variant/60 bg-surface/95 text-on-surface shadow-sm">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
        @if ($badge)
            <span class="floating-pill">{{ $badge }}</span>
        @endif
    </div>
    <div class="flex flex-col gap-[2px]">
        <span class="font-label text-[13px] font-medium text-on-surface/80">{{ $label }}</span>
        <div class="flex items-baseline gap-xs">
            <span class="font-code text-[28px] font-bold leading-[32px] tracking-[-0.02em] text-on-surface tabular-nums">{{ $value }}</span>
            @if ($unit)
                <span class="font-label text-[12px] font-medium text-on-surface/75">{{ $unit }}</span>
            @endif
        </div>
    </div>
</x-wave-card>
