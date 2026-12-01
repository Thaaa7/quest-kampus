@props(['value', 'max' => 10, 'color' => 'bg-primary', 'label'])
<div {{ $attributes->class('grid gap-[2px] border-2 border-ink p-[2px]') }} style="grid-template-columns: repeat({{ $max }}, minmax(0, 1fr))" role="img" aria-label="{{ $label }}">
    @for ($i = 0; $i < $max; $i++)
        <span @class(['h-sm', $i < min($value, $max) ? $color : 'hp-empty'])></span>
    @endfor
</div>
