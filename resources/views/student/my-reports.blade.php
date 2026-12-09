@php
    $tabs = [
        'aktif' => 'Aktif',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak / Tidak Valid',
    ];
@endphp
<x-layouts.mobile title="Laporan Saya" heading="Laporan Saya" :subtitle="$validCount.' laporan valid selesai tercatat'" nav="laporan" wide>
    <div class="flex flex-col gap-md sm:flex-row sm:items-end sm:justify-between border-b border-outline-variant">
        <div class="flex overflow-x-auto no-scrollbar" role="tablist" aria-label="Status laporan saya">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('my-reports', ['tab' => $key]) }}" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
                   @class(['tab', 'tab-active' => $tab === $key])>
                    <span>{{ $label }}</span>
                    <span class="floating-pill py-0 px-sm text-[11px] font-code">{{ $counts[$key] ?? 0 }}</span>
                </a>
            @endforeach
        </div>
        <a href="{{ route('report.direct.create') }}" class="btn-primary btn-sm w-full sm:w-auto sm:mb-sm shrink-0">
            <x-icon name="add" class="h-4 w-4" /> Buat Laporan Baru
        </a>
    </div>

    @if ($reports->isEmpty())
        <div class="panel flex flex-col items-center gap-md px-lg py-3xl text-center">
            <x-icon name="assignment" class="h-10 w-10 text-on-surface-variant" />
            <p class="font-title text-title">Belum ada laporan pada tab ini</p>
            <p class="meta max-w-[42ch]">
                @if ($tab === 'ditolak')
                    Tidak ada laporan Anda yang ditolak sebagai laporan tidak valid.
                @elseif ($tab === 'selesai')
                    Laporan yang telah diperbaiki teknisi beserta foto Before/After akan tampil di sini.
                @else
                    Pindai atau unggah stiker QR di ruangan kampus untuk mulai melaporkan kerusakan fasilitas.
                @endif
            </p>
        </div>
    @else
        <div class="flex flex-col gap-md">
            @foreach ($reports as $report)
                <div class="flex flex-col gap-xs">
                    <x-timeline-report-card :report="$report" />
                    @if ($report->status === \App\Models\Report::DITOLAK)
                        <div class="sm:ml-[76px] alert-banner py-sm text-[13px]">
                            <strong>Alasan teknisi:</strong> {{ $report->reject_reason }}
                            @if ($report->technician_note)
                                <span class="block text-[12px] opacity-85">{{ $report->technician_note }}</span>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="pt-sm">
            {{ $reports->links() }}
        </div>
    @endif
</x-layouts.mobile>
