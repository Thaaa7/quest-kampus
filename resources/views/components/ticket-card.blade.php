@props(['report', 'user' => null])
@php
    $isReporter = $user && $report->reporter_id === $user->id;
    $supporters = $report->confirmationsCount();
@endphp
<article {{ $attributes->class(['card flex flex-col gap-md p-lg', 'border-accent/45' => $report->is_urgent && $report->isOpen()]) }}>
    <div class="flex items-start justify-between gap-md">
        <div class="flex min-w-0 items-start gap-sm">
            <span class="mt-[2px] inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-inset text-on-surface-variant">
                <x-icon :name="$report->categoryIcon()" class="h-5 w-5" />
            </span>
            <div class="flex min-w-0 flex-col gap-[2px]">
                <span class="font-code text-code-sm text-on-surface-variant">#{{ $report->number }} · {{ $report->categoryLabel() }}</span>
                <h3 class="card-title">{{ $report->description }}</h3>
            </div>
        </div>
        <x-stamp :status="$report->stamp()" class="shrink-0" />
    </div>
    <p class="meta">{{ $report->room->code }}, {{ $report->room->name }} ({{ $report->room->building->name }})</p>
    @if ($report->status === \App\Models\Report::DITOLAK)
        <div class="alert-banner py-sm text-[13px]">
            <strong>Alasan penolakan:</strong> {{ $report->reject_reason }}.
            @if ($report->rejected_at)
                <span class="block text-[12px] opacity-85">Ditutup {{ \App\Support\Format::date($report->rejected_at) }} · Tidak dihitung ke kuota sertifikat</span>
            @endif
        </div>
    @endif
    <div class="flex flex-wrap items-center justify-between gap-sm border-t border-outline-variant pt-md">
        <div class="flex flex-wrap items-center gap-sm">
            @if ($user)
                <span class="meta">{{ $isReporter ? 'Pelapor' : 'Pendukung Laporan' }} · {{ $supporters }} konfirmasi</span>
            @else
                <span class="meta">{{ $supporters }} konfirmasi</span>
            @endif
        </div>
        <a href="{{ route('reports.show', $report) }}" class="link" aria-label="Lihat detail laporan {{ $report->number }}">Lihat detail</a>
    </div>
</article>
