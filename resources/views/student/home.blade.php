@php
    $hour = now()->hour;
    $greeting = $hour < 11 ? 'Selamat Pagi' : ($hour < 15 ? 'Selamat Siang' : ($hour < 18 ? 'Selamat Sore' : 'Selamat Malam'));
@endphp
<x-layouts.mobile title="Beranda Pelapor" nav="beranda" wide>
    {{-- Header Sapaan Hangat + Quick Search --}}
    <section class="flex flex-col gap-md sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-md">
            <x-avatar :user="$user" size="md" />
            <div>
                <p class="font-headline text-[20px] sm:text-[22px] font-bold leading-tight text-on-surface">{{ $greeting }}, {{ explode(' ', $user->name)[0] }}</p>
                <p class="meta mt-[2px]">{{ $user->name }} · {{ $user->faculty ?: $user->identifier }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-sm sm:gap-md">
            <span class="floating-pill font-code text-[12px]">{{ $validCount }} laporan valid</span>
            <a href="{{ route('reports.index') }}" class="btn-secondary btn-sm">
                <x-icon name="search" class="h-4 w-4" /> Cari Laporan
            </a>
        </div>
    </section>

    {{-- Blue Wave Card CTA Utama: Lapor Langsung atau Pindai / Upload QR --}}
    <x-wave-card tone="blue" padding="p-lg sm:p-xl">
        <div class="flex flex-col gap-lg sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col gap-xs max-w-[46ch]">
                <span class="floating-pill self-start text-[11px]">Pelaporan Cepat Fasilitas</span>
                <h1 class="font-headline text-[20px] sm:text-[22px] font-bold text-on-surface mt-xs">Ada fasilitas ruangan rusak?</h1>
                <p class="font-label text-label text-on-surface/80">Laporkan langsung dengan memilih gedung &amp; ruangan dari dashboard, atau pindai stiker QR di pintu ruangan.</p>
            </div>
            <div class="flex flex-col gap-sm sm:flex-row sm:items-center shrink-0">
                <a href="{{ route('report.direct.create') }}" class="btn-primary w-full sm:w-auto">
                    <x-icon name="add" class="h-5 w-5" /> Buat Laporan Langsung
                </a>
                <a href="{{ route('scan') }}" class="btn-secondary w-full sm:w-auto">
                    <x-icon name="qr_code_scanner" class="h-5 w-5" /> Pindai / Upload QR
                </a>
            </div>
        </div>
    </x-wave-card>

    @if ($latest)
        <section class="flex flex-col gap-md" aria-labelledby="laporan-terbaru-anda">
            <div class="flex flex-col items-start gap-xs sm:flex-row sm:items-end sm:justify-between">
                <h2 id="laporan-terbaru-anda" class="section-title">Laporan Aktif Anda</h2>
                <a href="{{ route('my-reports') }}" class="link shrink-0 whitespace-nowrap text-[13px]">Lihat semua</a>
            </div>
            <x-timeline-report-card :report="$latest" />
        </section>
    @endif

    {{-- Grid Status Gedung Kampus (Dapat diklik untuk melihat daftar ruangan & melapor langsung) --}}
    <section class="flex flex-col gap-md" aria-labelledby="status-gedung-judul">
        <div class="flex flex-col items-start gap-xs sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 id="status-gedung-judul" class="section-title">Status Kondisi Gedung</h2>
                <p class="meta mt-[2px]">Pilih gedung untuk melihat daftar ruangan atau membuat laporan kerusakan langsung.</p>
            </div>
            <a href="{{ route('reports.index') }}" class="link shrink-0 whitespace-nowrap text-[13px]">Semua laporan</a>
        </div>
        <div class="grid grid-cols-1 gap-md sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($buildings as $b)
                <a href="{{ route('buildings.show', $b['id']) }}" class="block group focus-visible:outline-none">
                    <x-wave-card :tone="$b['tone']" padding="p-lg" class="flex flex-col justify-between gap-md min-h-[132px] group-hover:shadow-md">
                        <div class="flex items-center justify-between gap-sm">
                            <span class="font-code text-[12px] font-bold text-on-surface/80">{{ $b['code'] }}</span>
                            <span class="floating-pill text-[11px]">
                                {{ $b['open'] > 0 ? $b['open'].' aktif' : 'Aman' }}
                            </span>
                        </div>
                        <div class="flex flex-col gap-xs">
                            <h3 class="font-label text-[16px] font-bold text-on-surface">{{ $b['name'] }}</h3>
                            <div class="flex flex-wrap items-center justify-between gap-x-md gap-y-xs pt-xs">
                                <p class="font-caption text-[12px] text-on-surface/80">
                                    {{ $b['rooms'] }} ruangan · {{ $b['status_label'] }}
                                </p>
                                <span class="font-label text-[12px] font-semibold text-on-surface/90 group-hover:underline">Lihat ruangan &rarr;</span>
                            </div>
                        </div>
                    </x-wave-card>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Linimasa Aktivitas Kampus Terbaru --}}
    <section class="flex flex-col gap-md" aria-labelledby="aktivitas-kampus-judul">
        <div class="flex flex-col items-start gap-xs sm:flex-row sm:items-end sm:justify-between">
            <h2 id="aktivitas-kampus-judul" class="section-title">Aktivitas Laporan Kampus</h2>
            <a href="{{ route('reports.index') }}" class="link shrink-0 whitespace-nowrap text-[13px]">Buka Semua Laporan</a>
        </div>
        @if ($activity->isEmpty())
            <p class="panel px-lg py-xl text-center meta">Belum ada aktivitas laporan terbaru.</p>
        @else
            <div class="flex flex-col gap-md">
                @foreach ($activity as $item)
                    <x-timeline-report-card :report="$item" />
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.mobile>
