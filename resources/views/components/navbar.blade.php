@props(['active' => null])
@php
    use App\Models\User;

    $user = auth()->user();
    $links = match ($user?->role) {
        User::MAHASISWA => [
            'beranda' => ['Beranda', route('beranda')],
            'semua' => ['Semua Laporan', route('reports.index')],
            'laporan' => ['Laporan Saya', route('my-reports')],
            'profil' => ['Profil & Sertifikat', route('profile')],
        ],
        User::TEKNISI => [
            'antrean' => ['Antrean Masalah', route('technician.queue')],
        ],
        User::ADMIN => [
            'stats' => ['Statistik', route('admin.stats')],
            'reports' => ['Audit Laporan', route('admin.reports')],
            'users' => ['Akun Pengguna', route('admin.users.index')],
            'buildings' => ['Gedung', route('admin.buildings.index')],
            'rooms' => ['Ruangan & QR', route('admin.rooms')],
        ],
        default => [],
    };
    $student = $user?->role === User::MAHASISWA;
    $roleLabel = $user?->roleLabel();
@endphp
<header class="sticky top-0 z-30 border-b border-outline-variant bg-surface/95 backdrop-blur">
    <div class="mx-auto flex h-[60px] max-w-[1280px] items-center gap-md px-lg md:px-xl">
        <a href="{{ $user ? $user->homeRoute() : route('login') }}" class="inline-flex shrink-0 items-center gap-sm whitespace-nowrap font-headline text-[16px] font-semibold tracking-[-0.02em] text-on-surface md:text-[17px]">
            <span class="inline-flex h-[32px] w-[32px] items-center justify-center rounded-xl bg-primary font-code text-[12px] font-bold text-on-primary shadow-sm" aria-hidden="true">LF</span>
            <span>Lapor Fasilitas</span>
        </a>

        @if ($links)
            <nav class="ml-lg hidden h-full items-center gap-xs md:flex" aria-label="Navigasi utama">
                @foreach ($links as $key => [$label, $url])
                    <a href="{{ $url }}" @if ($active === $key) aria-current="page" @endif
                       @class(['inline-flex h-full min-h-[44px] items-center gap-sm border-b-2 px-md font-label text-[13px] transition-colors duration-state-change ease-state-change', 'border-primary font-semibold text-primary' => $active === $key, 'border-transparent font-medium text-on-surface-variant hover:border-outline-variant hover:text-on-surface' => $active !== $key])>
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        @endif

        <div class="ml-auto flex items-center gap-sm">
            <button type="button" class="btn-secondary btn-sm px-sm" data-theme-toggle aria-pressed="false" aria-label="Ganti mode warna">
                <svg data-theme-dark class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                <svg data-theme-light hidden class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
                <span data-theme-label class="hidden sm:inline text-[12px]">Dark</span>
            </button>

            @if ($student)
                <a href="{{ route('scan') }}" @if ($active === 'pindai') aria-current="page" @endif class="btn-primary btn-sm hidden md:inline-flex">
                    <x-icon name="qr_code_scanner" class="h-4 w-4" />Pindai QR
                </a>
                <form method="POST" action="{{ route('logout') }}" class="md:hidden">
                    @csrf
                    <button type="submit" class="btn-icon" aria-label="Keluar" title="Keluar">
                        <x-icon name="logout" class="h-5 w-5" />
                    </button>
                </form>
            @elseif ($roleLabel)
                <span class="hidden font-label text-caption text-on-surface-variant md:inline-flex">{{ $roleLabel }} · {{ $user->name }}</span>
            @elseif (! request()->routeIs('login'))
                <a href="{{ route('login') }}" class="btn-secondary btn-sm">Masuk</a>
            @endif

            @if ($user)
                <form method="POST" action="{{ route('logout') }}" class="hidden md:block">
                    @csrf
                    <button type="submit" class="btn-ghost btn-sm">Keluar</button>
                </form>
            @endif
        </div>
    </div>
</header>
