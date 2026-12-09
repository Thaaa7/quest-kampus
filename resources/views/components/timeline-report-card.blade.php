@props(['report', 'href' => null, 'showRightMeta' => true])
@php
    $url = $href ?? route('reports.show', $report);
    $tone = $report->tone();
    $status = $report->stamp();
    $rightText = match (true) {
        $report->status === 'selesai' => 'Foto After Sah',
        $report->status === 'ditolak' => $report->reject_reason ?: 'Ditolak',
        $report->status === 'sedang_dikerjakan' => $report->technician?->name ?? 'Sedang ditangani',
        $report->confirmationsCount() > 0 => $report->confirmationsCount().' konfirmasi',
        default => 'Baru masuk',
    };
    $timeDisplay = \App\Support\Format::time($report->created_at);
    $dateDisplay = \App\Support\Format::date($report->created_at);
    $showNumber = auth()->user()?->role !== \App\Models\User::MAHASISWA;
@endphp
<div {{ $attributes->class(['flex flex-col gap-xs sm:grid sm:grid-cols-[64px_1fr] sm:items-start sm:gap-md']) }}>
    <div class="hidden sm:flex sm:flex-col sm:items-end sm:pt-sm sm:text-right">
        <span class="font-code text-[13px] font-semibold text-on-surface tabular-nums">{{ $timeDisplay }}</span>
        <span class="font-code text-[11px] text-on-surface-variant tabular-nums">{{ $dateDisplay }}</span>
    </div>
    <a href="{{ $url }}" class="block group focus-visible:outline-none">
        <x-wave-card :tone="$tone" padding="p-lg" class="group-hover:shadow-md">
            <div class="flex flex-col gap-sm">
                <div class="flex items-center justify-between gap-sm sm:hidden text-[12px] text-on-surface/75 font-medium tabular-nums">
                    <span>{{ $timeDisplay }} · {{ $dateDisplay }}</span>
                    @if ($showNumber)
                        <span>#{{ $report->number }}</span>
                    @endif
                </div>
                <div class="flex flex-wrap items-center justify-between gap-sm">
                    <div class="flex flex-wrap items-center gap-sm">
                        <x-stamp :status="$status" />
                        @if ($showNumber)
                            <span class="hidden sm:inline font-code text-[12px] font-medium text-on-surface/75">#{{ $report->number }}</span>
                        @endif
                    </div>
                    @if ($showRightMeta)
                        <span class="floating-pill text-[11px]">{{ $rightText }}</span>
                    @endif
                </div>
                <h3 class="font-label text-[15px] font-semibold leading-[22px] text-on-surface">{{ $report->description }}</h3>
                <div class="flex flex-wrap items-center gap-x-md gap-y-xs font-caption text-[12px] text-on-surface/80">
                    <span class="inline-flex items-center gap-[4px] font-code font-medium">
                        <x-icon :name="$report->categoryIcon()" class="h-3.5 w-3.5" />
                        {{ $report->room->code }}
                    </span>
                    <span>{{ $report->room->name }} · {{ $report->room->building->name }}</span>
                </div>
            </div>
        </x-wave-card>
    </a>
</div>
