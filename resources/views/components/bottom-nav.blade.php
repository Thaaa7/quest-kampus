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
<nav class="fixed inset-x-4 bottom-3 z-30 rounded-full border border-outline-variant bg-surface/95 px-sm pb-[env(safe-area-inset-bottom)] shadow-lg backdrop-blur md:hidden" aria-label="Navigasi bawah">
    <div class="mx-auto grid h-[66px] max-w-[720px] grid-cols-5 items-center">
        @foreach ($items as $key => [$label, $icon, $url])
            @php($isCurrent = $active === $key)
            @if ($key === 'pindai')
                <a href="{{ $url }}" @if ($isCurrent) aria-current="page" @endif class="-mt-4 flex flex-col items-center justify-center gap-[4px]">
                    <span class="flex h-[46px] w-[46px] items-center justify-center rounded-full bg-primary text-on-primary shadow-md ring-4 ring-background transition-colors duration-state-change ease-state-change hover:bg-primary-hover">
                        <x-icon :name="$icon" :fill="$isCurrent" class="h-6 w-6" />
                    </span>
                    <span class="font-label text-[11px] font-semibold leading-none text-primary">{{ $label }}</span>
                </a>
            @else
                <a href="{{ $url }}" @if ($isCurrent) aria-current="page" @endif
                   @class(['flex h-full min-w-0 flex-col items-center justify-center gap-[4px] px-xs font-label text-[11px] leading-none transition-colors duration-state-change ease-state-change', 'font-semibold text-primary' => $isCurrent, 'text-on-surface-variant hover:text-on-surface' => ! $isCurrent])>
                    <x-icon :name="$icon" :fill="$isCurrent" class="h-5 w-5" />
                    <span class="truncate">{{ $label }}</span>
                </a>
            @endif
        @endforeach
    </div>
</nav>
