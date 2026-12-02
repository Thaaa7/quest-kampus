@php
    use App\Support\Format;
    $tier = $user->tier();
    $next = $user->nextTier();
    $progress = $next ? (int) round($user->xp / $next['xp'] * 100) : 100;
    $firstName = strtok($user->name, ' ');
@endphp
<x-layouts.mobile title="Beranda" nav="beranda" wide>
    {{-- Banner hero: ilustrasi di atas pada ponsel, di kanan pada layar lebar. --}}
    <section class="card grid overflow-hidden md:grid-cols-[minmax(0,1fr)_minmax(0,1.15fr)]" aria-labelledby="sapaan">
        <div class="order-2 flex flex-col justify-center gap-md p-xl md:order-1">
            <p class="font-label text-label text-primary">Halo, {{ $firstName }}</p>
            <h1 id="sapaan" class="font-display text-[34px] leading-[40px] text-gold md:text-display">Ada fasilitas rusak?</h1>
            <p class="text-body text-on-surface-variant">Pindai QR di pintu ruangan untuk melapor atau ikut party. XP cair saat teknisi menyelesaikan tiketnya.</p>
            <div class="flex flex-wrap gap-sm pt-sm">
                <a href="{{ route('scan') }}" class="btn-primary"><x-icon name="qr_code_scanner" class="h-5 w-5" />Pindai / Lapor sekarang</a>
                <a href="{{ route('my-quests') }}" class="btn-secondary">Tiket Saya</a>
            </div>
        </div>
        <img src="{{ asset('images/kampus-malam.svg') }}" alt="" width="640" height="360" data-pixel class="order-1 aspect-[16/9] h-full w-full object-cover md:order-2 md:aspect-auto">
    </section>

    <div class="grid gap-xl lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
        <div class="flex min-w-0 flex-col gap-xl">
            <section class="flex flex-col gap-md" aria-labelledby="quest-terakhir">
                <h2 id="quest-terakhir" class="section-title">Quest aktif terakhir</h2>
                @if ($latest)
                    <x-ticket-card :quest="$latest" :user="$user" />
                @else
                    <div class="panel flex flex-col items-start gap-md p-lg">
                        <p class="text-body text-on-surface-variant">Belum ada tiket aktif. Saat menemukan kerusakan, pindai QR di pintu ruangan.</p>
                        <a href="{{ route('scan') }}" class="btn-primary btn-sm">Laporkan kerusakan</a>
                    </div>
                @endif
            </section>

            <section class="flex flex-col gap-md" aria-labelledby="status-gedung">
                <h2 id="status-gedung" class="section-title">Status gedung</h2>
                {{-- Satu baris per gedung supaya kartu karakter tidak terdorong jauh ke bawah di ponsel. --}}
                <ul class="panel flex flex-col divide-y divide-outline-variant">
                    @foreach ($buildings as $b)
                        <li class="flex flex-wrap items-center justify-between gap-x-md gap-y-xs px-lg py-md">
                            <div class="flex min-w-0 flex-col">
                                <span class="font-label text-[16px] font-bold">{{ $b['name'] }}</span>
                                <span class="meta">{{ $b['rooms'] }} ruangan, {{ $b['open'] }} kerusakan aktif</span>
                            </div>
                            @if ($b['open'] === 0)
                                <span class="font-label text-label text-success">Semua sehat</span>
                            @else
                                <div class="flex flex-col items-start gap-xs sm:items-end">
                                    <span class="font-code text-code-sm text-on-surface-variant"><span class="sr-only">Ruangan paling parah: </span>{{ $b['lowest']->code }}</span>
                                    <x-hp-meter :hp="$b['lowest']->hp()" size="sm" />
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside class="flex min-w-0 flex-col gap-xl">
            <section class="card flex flex-col gap-md p-lg" aria-labelledby="karakter">
                <h2 id="karakter" class="sr-only">Kartu karakter</h2>
                <div class="flex items-center gap-md">
                    <x-avatar :user="$user" size="lg" />
                    <div class="flex min-w-0 flex-col">
                        <span class="truncate font-label text-[18px] font-bold">{{ $user->name }}</span>
                        <span class="font-label text-label text-primary">{{ $tier['name'] ?? 'Belum ada tier' }}</span>
                    </div>
                </div>
                <div class="flex flex-col gap-xs">
                    <div class="bar-slot h-[20px]" role="img" aria-label="{{ Format::xp($user->xp) }}{{ $next ? ' dari '.Format::xp($next['xp']).' menuju '.$next['name'] : ', tier tertinggi' }}">
                        <div class="bar-fill h-full rounded-[1px] bg-gold" style="width: {{ max(0, min(100, $progress)) }}%"></div>
                    </div>
                    <p class="font-code text-code">
                        {{ Format::number($user->xp) }}{{ $next ? ' / '.Format::number($next['xp']) : '' }} XP
                    </p>
                    <p class="meta">{{ $next ? 'Menuju '.$next['name'] : 'Tier tertinggi sudah tercapai' }}</p>
                </div>
                <p class="flex items-center justify-between rounded border-2 border-outline-variant bg-surface-inset px-md py-sm font-label text-label">
                    XP tertunda <span class="font-code text-code font-bold text-gold">{{ Format::xp($pendingXp) }}</span>
                </p>
                <a href="{{ route('profile') }}" class="link self-start">Lihat XP Saya</a>
            </section>

            <section class="panel flex flex-col gap-md p-lg" aria-labelledby="aktivitas">
                <h2 id="aktivitas" class="section-title">Aktivitas terbaru</h2>
                @if ($activity->isEmpty())
                    <p class="meta">Belum ada laporan di kampus.</p>
                @else
                    {{-- Gaya quest log: garis vertikal dengan penanda di kiri. --}}
                    <ol class="flex flex-col gap-md border-l-2 border-outline-variant pl-md">
                        @foreach ($activity as $q)
                            <li class="relative flex flex-col gap-xs">
                                <span class="absolute -left-[21px] top-[6px] h-[10px] w-[10px] rounded-sm border-2 border-surface bg-primary" aria-hidden="true"></span>
                                <span class="font-label text-label">{{ $q->categoryShort() }}, {{ $q->room->code }}</span>
                                <span class="flex flex-wrap items-center gap-sm">
                                    <x-stamp :status="$q->status" />
                                    <time class="font-code text-code-sm text-on-surface-variant" datetime="{{ $q->updated_at->toIso8601String() }}">{{ $q->updated_at->diffForHumans() }}</time>
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </aside>
    </div>
</x-layouts.mobile>
