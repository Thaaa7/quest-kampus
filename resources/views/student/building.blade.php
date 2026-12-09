<x-layouts.mobile :title="$building->name" nav="beranda" :back="route('beranda')" back-label="Beranda" wide>
    <x-wave-card :tone="$summary['tone']" padding="p-lg sm:p-xl">
        <div class="flex flex-col gap-lg sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col gap-xs">
                <div class="flex flex-wrap items-center gap-sm">
                    <span class="font-code text-[13px] font-bold text-on-surface-variant">GEDUNG {{ $building->code }}</span>
                    <span class="pill-muted">{{ $summary['status_label'] }}</span>
                </div>
                <h1 class="font-headline text-[22px] sm:text-[24px] font-bold text-on-surface">{{ $building->name }}</h1>
                <p class="font-label text-label text-on-surface-variant">
                    {{ $rooms->count() }} ruangan terdaftar · {{ $summary['open'] }} laporan terbuka
                </p>
            </div>
            <a href="{{ route('report.direct.create', ['gedung' => $building->id]) }}" class="mx-cta w-full sm:w-auto shrink-0">
                <x-icon name="add" class="h-5 w-5" /> Buat Laporan di Gedung Ini
            </a>
        </div>
    </x-wave-card>

    <section class="flex flex-col gap-md" aria-labelledby="daftar-ruangan-gedung">
        <div class="flex flex-col gap-xs sm:flex-row sm:items-end sm:justify-between">
            <h2 id="daftar-ruangan-gedung" class="section-title">Daftar Ruangan</h2>
            <span class="meta">Pilih ruangan untuk melihat laporan aktif atau melapor langsung.</span>
        </div>

        @if ($rooms->isEmpty())
            <div class="mx-card px-lg py-2xl text-center meta">Belum ada ruangan terdaftar di gedung ini.</div>
        @else
            <div class="grid grid-cols-1 gap-md sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($rooms as $room)
                    @php
                        $openCount = $room->openReports->count();
                        $condStamp = match ($room->conditionStatus()) {
                            'mendesak' => 'mendesak',
                            'aktif' => 'ada_laporan',
                            default => 'normal',
                        };
                    @endphp
                    <article class="mx-card mx-card-link flex flex-col justify-between gap-md p-lg">
                        <div class="flex flex-col gap-xs">
                            <div class="flex items-center justify-between gap-sm">
                                <span class="font-code text-code-sm font-bold text-primary">{{ $room->code }}</span>
                                <x-stamp :status="$condStamp" />
                            </div>
                            <h3 class="card-title text-[16px]">{{ $room->name }}</h3>
                            <p class="meta">
                                {{ $room->floor !== null ? 'Lantai '.$room->floor : 'Semua lantai' }} · {{ $openCount }} laporan terbuka
                            </p>
                        </div>

                        <div class="mt-xs flex items-center gap-sm border-t border-outline-variant pt-md">
                            <a href="{{ route('rooms.show', $room) }}" class="btn-secondary btn-sm flex-1">Lihat Ruangan</a>
                            <a href="{{ route('report.direct.create', ['ruangan' => $room->id]) }}" class="btn-primary btn-sm flex-1">Lapor</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.mobile>
