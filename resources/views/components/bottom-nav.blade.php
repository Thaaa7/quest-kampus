@props(['active' => null])
@php
    $items = [
        'beranda' => ['Beranda', 'home', route('beranda')],
        'semua' => ['Semua', 'filter_list', route('reports.index')],
        'pindai' => ['Pindai', 'qr_code_scanner', route('scan')],
        'laporan' => ['Saya', 'assignment', route('my-reports')],
        'profil' => ['Profil', 'person', route('profile')],
    ];
@endphp
<nav class="mx-dock" aria-label="Navigasi bawah">
    <div class="mx-auto grid h-[68px] max-w-[720px] grid-cols-5 items-center px-xs">
        @foreach ($items as $key => [$label, $icon, $url])
            @php($isCurrent = $active === $key)
            @if ($key === 'pindai')
                <a href="{{ $url }}" @if ($isCurrent) aria-current="page" @endif class="-mt-7 flex flex-col items-center justify-center gap-[4px]">
                    <span class="mx-fab">
                        <x-icon :name="$icon" :fill="$isCurrent" class="h-6 w-6" />
                    </span>
                    <span @class(['font-label text-[11px] leading-none', 'font-bold text-primary' => $isCurrent, 'font-semibold text-on-surface-variant' => ! $isCurrent])>{{ $label }}</span>
                </a>
            @else
                <a href="{{ $url }}" @if ($isCurrent) aria-current="page" @endif
                   @class(['flex h-full min-w-0 flex-col items-center justify-center gap-[4px] px-xs font-label text-[11px] leading-none transition-colors duration-state-change ease-state-change', 'font-bold text-primary' => $isCurrent, 'font-medium text-on-surface-variant hover:text-on-surface' => ! $isCurrent])>
                    <x-icon :name="$icon" :fill="$isCurrent" class="h-[22px] w-[22px]" />
                    <span class="truncate">{{ $label }}</span>
                </a>
            @endif
        @endforeach
    </div>
</nav>
