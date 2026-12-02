@props([
    'title',
    'heading' => null,
    'subtitle' => null,
    'back' => null,
    'backLabel' => 'Kembali',
    'nav' => null,
    'codeHeading' => false,
    'dark' => false,
    'wordmark' => false,
    'wide' => false,
])
{{-- Layout mahasiswa dan tamu. Satu kolom 720 px untuk form dan detail, 1200 px untuk dasbor (wide). --}}
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body @class(['bg-camera-surface' => $dark])>
<a href="#konten" class="skip-link">Lewati ke konten</a>
<x-hud :active="$nav" />

<main id="konten" @class(['mx-auto flex w-full flex-1 flex-col gap-xl px-lg py-xl md:px-xl', 'max-w-[1200px]' => $wide, 'max-w-[720px]' => ! $wide])>
    @if ($back)
        <a href="{{ $back }}" class="link inline-flex min-h-[44px] items-center gap-xs self-start no-underline hover:underline">
            <x-icon name="arrow_back" class="h-5 w-5" />{{ $backLabel }}
        </a>
    @endif
    @if ($heading)
        <div class="flex items-start justify-between gap-md">
            <div class="flex min-w-0 flex-col gap-xs">
                <h1 @class(['font-code text-[20px] font-bold leading-[28px]' => $codeHeading, 'font-headline text-headline' => ! $codeHeading])>{{ $heading }}</h1>
                @if ($subtitle)
                    <p class="meta">{{ $subtitle }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    <x-flash />
    {{ $slot }}
    {{-- Aksi utama setelah isi form, supaya tetap terjangkau saat keyboard ponsel terbuka. --}}
    {{ $sticky ?? '' }}
</main>
{{ $after ?? '' }}
</body>
</html>
