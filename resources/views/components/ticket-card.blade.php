@props(['quest', 'user', 'got' => null])
@php
    $xp = config('kampusquest.xp');
    $isReporter = $quest->reporter_id === $user->id;
@endphp
{{-- Kartu tiket DESIGN.md: aset + ID, ruangan, status dan prioritas, metadata, lalu satu tautan detail. --}}
<article {{ $attributes->class(['card flex flex-col gap-md p-lg', 'border-accent' => $quest->is_raid_boss && $quest->isOpen()]) }}>
    <div class="flex items-start justify-between gap-md">
        <div class="flex min-w-0 items-start gap-sm">
            <x-icon :name="$quest->categoryIcon()" class="mt-[2px] h-6 w-6 shrink-0 text-primary" />
            <div class="flex min-w-0 flex-col">
                <h3 class="font-label text-[18px] font-bold leading-[24px]">{{ $quest->description }}</h3>
                <span class="font-code text-code-sm text-on-surface-variant">#{{ $quest->number }}</span>
            </div>
        </div>
        @if ($quest->isOpen())
            <span class="shrink-0 text-right"><span class="block font-code text-code font-bold text-gold">+{{ $isReporter ? $xp['discoverer_bonus'] : $xp['party'] }} XP</span><span class="meta">tertunda</span></span>
        @elseif ($got !== null)
            <span class="shrink-0 text-right"><span @class(['block font-code text-code font-bold', 'text-success' => $got >= 0, 'text-accent' => $got < 0])>{{ \App\Support\Format::xp($got, true) }}</span><span class="meta">{{ $quest->status === 'resolved' ? 'XP cair' : 'total' }}</span></span>
        @endif
    </div>
    <p class="font-label text-label text-on-surface-variant">{{ $quest->room->code }}, {{ $quest->room->name }}</p>
    <div class="flex flex-wrap items-center gap-sm">
        <x-stamp :status="$quest->status" />
        @if ($quest->is_raid_boss)
            <x-stamp status="raid" />
        @endif
        <span class="meta">{{ $isReporter ? 'Pelapor pertama' : 'Sudah dikonfirmasi' }}, {{ $quest->partyCount() }} konfirmasi</span>
    </div>
    @if ($quest->status === 'rejected')
        <p class="meta">{{ $quest->reject_reason }}. Ditinjau admin {{ \App\Support\Format::date($quest->moderated_at) }}.</p>
    @endif
    <a href="{{ route('quest.show', $quest) }}" class="btn-secondary btn-sm self-start" aria-label="Lihat tiket {{ $quest->number }}">Lihat tiket</a>
</article>
