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
    'flushTop' => false,
])
@php($showBottomNav = auth()->user()?->role === \App\Models\User::MAHASISWA)
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body @class(['min-h-screen flex flex-col', 'bg-camera-surface text-on-camera-surface' => $dark])>
<a href="#konten" class="skip-link">Lewati ke konten</a>
<x-navbar :active="$nav" />
{{ $hero ?? '' }}

<main id="konten" @class(['mx-auto flex w-full flex-1 flex-col gap-lg px-lg sm:gap-xl md:px-xl', 'pt-md sm:pt-lg' => $flushTop, 'pt-lg sm:pt-xl' => ! $flushTop, 'pb-[104px] md:pb-2xl' => $showBottomNav, 'pb-2xl' => ! $showBottomNav, 'max-w-[1280px]' => $wide, 'max-w-[760px]' => ! $wide])>
    @if ($back)
        <a href="{{ $back }}" class="link inline-flex min-h-[44px] items-center gap-sm self-start no-underline hover:underline">
            <x-icon name="arrow_back" class="h-5 w-5" />{{ $backLabel }}
        </a>
    @endif
    @if ($heading)
        <div class="flex flex-col gap-sm sm:flex-row sm:items-start sm:justify-between sm:gap-md">
            <div class="flex min-w-0 flex-col gap-xs">
                <h1 @class(['font-code text-[20px] font-bold leading-[28px]' => $codeHeading, 'font-headline text-[22px] font-bold leading-[28px] tracking-[-0.02em] sm:text-headline' => ! $codeHeading])>{{ $heading }}</h1>
                @if ($subtitle)
                    <p class="meta">{{ $subtitle }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif
    <x-flash />
    {{ $slot }}
    {{ $sticky ?? '' }}
</main>
@if ($showBottomNav)
    <x-bottom-nav :active="$nav" />
@endif
<x-export-reports-dialog />
{{ $after ?? '' }}
</body>
</html>
