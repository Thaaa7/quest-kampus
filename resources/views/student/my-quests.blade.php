@php
    use App\Support\Format;
    $tabs = ['aktif' => 'Aktif', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];
@endphp
<x-layouts.mobile title="Tiket Saya" heading="Tiket Saya" subtitle="Tiket yang kamu laporkan atau konfirmasi." nav="tiket" wide>
    <p class="font-label text-label text-on-surface-variant">{{ $counts['aktif'] }} tiket aktif, <span class="font-code text-gold">{{ Format::xp($pendingXp) }}</span> tertunda</p>

    <nav class="flex border-b-2 border-outline-variant" aria-label="Filter tiket">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('my-quests', ['tab' => $key]) }}" @class(['tab', 'tab-active' => $tab === $key]) @if ($tab === $key) aria-current="page" @endif>
                {{ $label }} ({{ $counts[$key] }})
            </a>
        @endforeach
    </nav>

    @if ($quests->isEmpty())
        <section class="panel flex flex-col items-center gap-lg px-lg py-2xl text-center">
            @if ($tab === 'aktif' && $counts->sum() === 0)
                <p class="text-body text-on-surface-variant">Belum ada tiket aktif. Saat menemukan kerusakan, pindai QR di pintu ruangan untuk melapor.</p>
                <a href="{{ route('scan') }}" class="btn-primary">Laporkan kerusakan</a>
            @elseif ($tab === 'aktif')
                <p class="text-body text-on-surface-variant">Tidak ada tiket yang sedang berjalan. Riwayatmu ada di tab Selesai.</p>
            @elseif ($tab === 'selesai')
                <p class="text-body text-on-surface-variant">Belum ada tiket yang diselesaikan teknisi.</p>
            @else
                <p class="text-body text-on-surface-variant">Tidak ada laporan yang ditolak.</p>
            @endif
        </section>
    @else
        <div class="grid gap-lg md:grid-cols-2">
            @foreach ($quests as $quest)
                <x-ticket-card :quest="$quest" :user="$user" :got="(int) ($earned[$quest->id] ?? 0)" />
            @endforeach
        </div>
    @endif
</x-layouts.mobile>
