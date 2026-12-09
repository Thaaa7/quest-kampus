@php
    use App\Support\Format;
    $threshold = config('laporfasilitas.urgent.threshold');
    $window = config('laporfasilitas.urgent.window_minutes');
    $progressPct = min(100, (int) round(($recent / max(1, $threshold)) * 100));
@endphp
<x-layouts.mobile title="Konfirmasi Laporan" heading="Konfirmasi Laporan" :subtitle="$report->room->code.' · '.$report->room->name" :back="route('reports.index')" back-label="Semua Laporan" nav="semua">
    <article class="mx-card flex flex-col gap-md p-lg">
        <div class="flex flex-wrap items-center justify-between gap-sm">
            <span class="font-code text-code-sm text-on-surface-variant">{{ $report->categoryLabel() }}</span>
            <x-stamp :status="$report->stamp()" />
        </div>
        <h2 class="card-title text-[20px]">{{ $report->description }}</h2>
        <p class="meta">{{ $report->room->code }} · {{ $report->room->name }} · Dilaporkan {{ Format::time($report->created_at) }} ({{ $report->reporter->name }})</p>
        <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                data-lightbox-src="{{ route('photo', [$report, 'before']) }}"
                data-lightbox-title="Foto kerusakan {{ $report->room->code }}"
                data-lightbox-caption="{{ $report->description }}">
            <img src="{{ route('photo', [$report, 'before']) }}" alt="Foto kondisi kerusakan sebelum diperbaiki" class="aspect-[4/3] w-full object-cover">
            <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><x-icon name="zoom_in" class="h-4 w-4" /> Perbesar</span>
        </button>
    </article>

    <x-wave-card :tone="$report->is_urgent ? 'red' : 'blue'" padding="p-lg sm:p-xl">
        <div class="flex flex-col gap-sm">
            <div class="flex items-center justify-between gap-sm">
                <span class="font-label text-[15px] font-bold text-on-surface">{{ $recent }} / {{ $threshold }} konfirmasi dalam {{ $window }} menit</span>
                <span class="pill-muted font-code">{{ $report->confirmations_count }} total</span>
            </div>
            <p class="font-caption text-caption text-on-surface-variant">
                @if ($report->is_urgent)
                    Laporan ini sudah berstatus <strong>Prioritas Mendesak</strong> dan disematkan di urutan teratas antrean teknisi.
                @else
                    Bila mencapai {{ $threshold }} konfirmasi dalam {{ $window }} menit, tiket naik otomatis menjadi <strong>Prioritas Mendesak</strong>.
                @endif
            </p>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface-muted" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progressPct }}" aria-label="Progres konfirmasi prioritas mendesak">
                <div class="h-full rounded-full {{ $report->is_urgent ? 'bg-accent' : 'bg-primary' }} transition-all" style="width: {{ $progressPct }}%"></div>
            </div>
        </div>
    </x-wave-card>

    <div class="flex flex-col gap-md">
        @if ($confirmed)
            <div class="notice-success flex items-center gap-sm" role="status">
                <x-icon name="check_circle" class="h-5 w-5" />
                <span>Anda sudah mengonfirmasi masalah ini sebagai Pendukung Laporan.</span>
            </div>
        @elseif (! $report->isOpen())
            <div class="notice-info">Laporan ini sudah ditutup ({{ $report->stamp() }}).</div>
        @else
            <form method="POST" action="{{ route('reports.confirm', $report) }}" data-submitting="Mengonfirmasi…">
                @csrf
                <button type="submit" class="mx-cta w-full">Konfirmasi Masalah Ini</button>
            </form>
        @endif

        @if ($report->isOpen())
            <a href="{{ route('report.direct.create', ['ruangan' => $report->room_id, 'beda' => $report->category]) }}" class="btn-secondary w-full">
                Masalahnya berbeda? Buat laporan baru
            </a>
        @endif
    </div>

    @if ($supporters->isNotEmpty())
        <section class="flex flex-col gap-sm">
            <h2 class="field-label">Pendukung Laporan Terbaru</h2>
            <div class="flex flex-wrap gap-xs">
                @foreach ($supporters as $supporter)
                    <span class="pill-muted">{{ $supporter->name }}</span>
                @endforeach
            </div>
        </section>
    @endif

    <x-slot:after>
        <x-photo-lightbox />
    </x-slot:after>
</x-layouts.mobile>
