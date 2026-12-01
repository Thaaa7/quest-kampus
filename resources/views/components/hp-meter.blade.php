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
    {{-- Bar nyawa ala gim: bingkai tinta, ruas kosong diarsir, ruas merah berkedip tiga kali saat kritis. --}}
    <div @class(['grid grid-cols-10 gap-[2px] border-2 border-ink bg-surface p-[2px]', 'flex-1' => $size !== 'sm', 'w-[88px]' => $size === 'sm']) role="img" aria-label="HP {{ $hp }} dari 100, {{ strtolower($zoneLabel) }}">
        @for ($i = 0; $i < 10; $i++)
            <span @class([$height, $i < $filled ? $fill : 'hp-empty', 'animate-[pixel-blink_0.8s_steps(1,end)_3]' => $zone === 'kritis' && $i < $filled])></span>
        @endfor
    </div>
    <span @class(['whitespace-nowrap font-code tabular-nums', $size === 'sm' ? 'text-code-sm' : 'text-code', $zone === 'sehat' ? 'text-on-surface' : $text])>{{ $hp }}/100{{ $size === 'sm' ? '' : ' HP' }}</span>
    @if ($label && $size !== 'sm')
        <span @class(['font-label text-label', $text])>{{ $zoneLabel }}</span>
    @endif
</div>
