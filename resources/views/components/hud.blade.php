@props(['active' => null])
@php
    use App\Models\Quest;
    use App\Models\User;
    use App\Support\Format;
    use App\Support\Tiers;

    $user = auth()->user();
    $links = match ($user?->role) {
        User::MAHASISWA => [
            'beranda' => ['Beranda', route('beranda'), 0],
            'tiket' => ['Tiket Saya', route('my-quests'), 0],
            'xp' => ['XP Saya', route('profile'), 0],
        ],
        User::TEKNISI => [
            'antrean' => ['Antrean Tiket', route('technician.queue'), 0],
        ],
        User::ADMIN => [
            'stats' => ['Statistik', route('admin.stats'), 0],
            'moderation' => ['Moderasi', route('admin.moderation'), Quest::open()->whereNotNull('flagged_at')->count()],
            'rooms' => ['Data Kampus', route('admin.rooms'), 0],
            'map' => ['Denah QR', route('admin.map'), 0],
        ],
        default => [],
    };
    $student = $user?->role === User::MAHASISWA;
    $roleLabel = [User::TEKNISI => 'Teknisi', User::ADMIN => 'Admin'][$user?->role] ?? null;
    $tier = $student ? Tiers::current($user->xp) : null;
@endphp
{{-- Navbar HUD lengket: identitas di kiri, tautan di tengah, kapsul akun di kanan. Di ponsel tautan pindah ke panel Menu. --}}
<header class="sticky top-0 z-30 border-b-2 border-outline-variant bg-surface">
    <div class="mx-auto flex min-h-[64px] max-w-[1200px] items-center gap-md px-lg md:px-xl">
        <a href="{{ $user ? $user->homeRoute() : route('login') }}" class="shrink-0 whitespace-nowrap font-headline text-[18px] font-semibold leading-none text-gold md:text-[24px]">Kampus Quest</a>

        @if ($links)
            <nav class="ml-lg hidden items-center gap-xs md:flex" aria-label="Navigasi utama">
                @foreach ($links as $key => [$label, $url, $badge])
                    <a href="{{ $url }}" @if ($active === $key) aria-current="page" @endif
                       @class(['inline-flex min-h-[44px] items-center gap-sm rounded border-b-2 px-md font-label text-[15px] font-medium', 'border-primary text-primary' => $active === $key, 'border-transparent text-on-surface-variant hover:text-on-surface' => $active !== $key])>
                        {{ $label }}
                        @if ($badge)
                            <span class="rounded-full border border-accent bg-surface-inset px-sm font-code text-code-sm text-accent"><span class="sr-only">menunggu ditinjau: </span>{{ $badge }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        @endif

        <div class="ml-auto flex items-center gap-sm">
            @if ($student)
                <span class="hidden items-center gap-xs rounded-full border border-gold bg-surface-inset px-md py-xs font-code text-code text-gold lg:inline-flex">
                    <x-icon name="star" class="h-4 w-4" fill />{{ Format::xp($user->xp) }} <span class="sr-only">XP cair</span>
                </span>
                <span class="hidden rounded-full border border-outline bg-surface-inset px-md py-xs font-label text-label text-on-surface-variant lg:inline-flex">{{ $tier ? $tier['name'] : 'Belum ada tier' }}</span>
                <a href="{{ route('scan') }}" @if ($active === 'pindai') aria-current="page" @endif class="btn-primary btn-sm">
                    <x-icon name="qr_code_scanner" class="h-5 w-5" /><span class="max-[359px]:sr-only">Pindai</span>
                </a>
            @elseif ($roleLabel)
                <span class="hidden rounded-full border border-outline bg-surface-inset px-md py-xs font-label text-label text-on-surface-variant md:inline-flex">{{ $roleLabel }} · {{ $user->name }}</span>
            @elseif (! request()->routeIs('login'))
                <a href="{{ route('login') }}" class="btn-secondary btn-sm">Masuk</a>
            @endif

            @if ($user)
                <form method="POST" action="{{ route('logout') }}" class="hidden md:block">
                    @csrf
                    <button type="submit" class="btn-ghost btn-sm">Keluar</button>
                </form>
                <details class="md:hidden" data-menu>
                    <summary class="btn-secondary btn-sm list-none [&::-webkit-details-marker]:hidden">
                        <x-icon name="menu" class="h-5 w-5" />Menu
                    </summary>
                    <div class="absolute inset-x-0 top-full border-b-2 border-outline-variant bg-surface px-lg pb-lg pt-sm" style="box-shadow: 0 4px 0 #050814">
                        <nav class="flex flex-col" aria-label="Navigasi utama">
                            @foreach ($links as $key => [$label, $url, $badge])
                                <a href="{{ $url }}" @if ($active === $key) aria-current="page" @endif
                                   @class(['flex min-h-[48px] items-center justify-between border-b border-outline-variant font-label text-body', 'font-semibold text-primary' => $active === $key, 'text-on-surface' => $active !== $key])>
                                    {{ $label }}
                                    @if ($badge)
                                        <span class="rounded-full border border-accent bg-surface-inset px-sm font-code text-code-sm text-accent"><span class="sr-only">menunggu ditinjau: </span>{{ $badge }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </nav>
                        <div class="mt-md flex flex-wrap items-center gap-sm">
                            @if ($student)
                                <span class="inline-flex items-center gap-xs rounded-full border border-gold bg-surface-inset px-md py-xs font-code text-code text-gold"><x-icon name="star" class="h-4 w-4" fill />{{ Format::xp($user->xp) }}</span>
                                <span class="rounded-full border border-outline bg-surface-inset px-md py-xs font-label text-label text-on-surface-variant">{{ $tier ? $tier['name'] : 'Belum ada tier' }}</span>
                            @elseif ($roleLabel)
                                <span class="meta">{{ $roleLabel }} · {{ $user->name }}</span>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="ml-auto">
                                @csrf
                                <button type="submit" class="btn-secondary btn-sm">Keluar</button>
                            </form>
                        </div>
                    </div>
                </details>
            @endif
        </div>
    </div>
</header>