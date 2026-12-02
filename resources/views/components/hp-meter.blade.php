@props(['hp', 'size' => 'md', 'label' => true])
@php
    $zone = \App\Models\Room::zoneFor($hp);
    $filled = (int) round($hp / 10);
    $fill = ['sehat' => 'bg-success', 'perhatian' => 'bg-secondary-fill', 'kritis' => 'bg-accent'][$zone];
    $text = ['sehat' => 'text-success', 'perhatian' => 'text-secondary', 'kritis' => 'text-accent'][$zone];
    $zoneLabel = ['sehat' => 'Sehat', 'perhatian' => 'Perlu perhatian', 'kritis' => 'Kritis'][$zone];
    $height = $size === 'sm' ? 'h-[8px]' : 'h-[12px]';
@endphp
<div {{ $attributes->class(['flex items-center', $size === 'sm' ? 'gap-sm' : 'gap-md']) }}>
    {{-- Bar HP bersegmen: angka, label, dan bar berasal dari nilai HP yang sama. --}}
    <div @class(['bar-slot grid grid-cols-10 gap-[2px]', 'flex-1' => $size !== 'sm', 'w-[88px]' => $size === 'sm']) role="img" aria-label="HP {{ $hp }} dari 100, {{ strtolower($zoneLabel) }}">
        @for ($i = 0; $i < 10; $i++)
            <span @class([$height, 'rounded-[1px]', $i < $filled ? $fill.' bar-fill' : 'bg-meter-empty'])></span>
        @endfor
    </div>
    <span @class(['whitespace-nowrap font-code tabular-nums', $size === 'sm' ? 'text-code-sm' : 'text-code', $zone === 'sehat' ? 'text-on-surface' : $text])>HP {{ $hp }}/100</span>
    @if ($label && $size !== 'sm')
        <span @class(['font-label text-label', $text])>{{ $zoneLabel }}</span>
    @endif
</div>
