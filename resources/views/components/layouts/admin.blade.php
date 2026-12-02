@props(['title', 'active'])
<!DOCTYPE html>
<html lang="id">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body>
<a href="#konten" class="skip-link">Lewati ke konten</a>
<x-hud :active="$active" />
<main id="konten" class="mx-auto flex w-full max-w-[1200px] flex-col gap-xl px-lg py-xl md:px-xl">
    <x-flash />
    {{ $slot }}
</main>
</body>
</html>
