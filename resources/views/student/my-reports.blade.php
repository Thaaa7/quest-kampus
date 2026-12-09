@php
    $tabs = [
        'aktif' => 'Aktif',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];
@endphp
<x-layouts.mobile title="Laporan Saya" nav="laporan" wide flush-top>
    <x-slot:hero>
        <section class="mx-header" aria-label="Header Laporan Saya">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto max-w-[1280px] px-lg pt-lg md:px-xl">
                <div class="flex items-center justify-between gap-md">
                    <div class="min-w-0">
                        <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Laporan Saya</h1>
                        <p class="mt-[2px] font-caption text-[13px] text-white/80">{{ $validCount }} laporan valid selesai tercatat</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-xs">
                        <button type="button" data-dialog-open="export-reports-dialog" class="btn-brand-ghost btn-sm">
                            <x-icon name="download" class="h-4 w-4" /> Unduh Rekap
                        </button>
                        <a href="{{ route('report.direct.create') }}" class="btn-brand-ghost btn-sm hidden sm:inline-flex">
                            <x-icon name="add" class="h-4 w-4" /> Buat Laporan
                        </a>
                    </div>
                </div>

                <div class="mt-md grid grid-cols-3" role="tablist" aria-label="Status laporan saya">
                    @foreach ($tabs as $key => $label)
                        @php($isTab = $tab === $key)
                        <a href="{{ route('my-reports', ['tab' => $key]) }}" role="tab" aria-selected="{{ $isTab ? 'true' : 'false' }}"
                           @class(['flex min-h-[46px] items-center justify-center gap-xs border-b-[3px] px-xs font-label text-[13px] transition-colors sm:text-[14px]', 'border-white font-semibold text-white' => $isTab, 'border-transparent font-medium text-white/75 hover:text-white' => ! $isTab])>
                            <span class="truncate">{{ $label }}</span>
                            <span class="rounded-full bg-white/20 px-[7px] py-[1px] font-code text-[11px] font-semibold text-white">{{ $counts[$key] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </x-slot:hero>

    @if ($reports->isEmpty())
        <div class="mx-card flex flex-col items-center gap-md px-lg py-2xl text-center">
            <span class="flex h-20 w-20 items-center justify-center rounded-full bg-surface-inset text-on-surface-variant/60" aria-hidden="true">
                <x-icon name="assignment" class="h-10 w-10" />
            </span>
            <div class="flex flex-col gap-xs">
                <p class="font-title text-title text-on-surface">Belum ada laporan pada tab ini</p>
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
            <a href="{{ route('report.direct.create') }}" class="mx-cta mt-xs w-full max-w-[320px]">
                Buat Laporan Baru
            </a>
        </div>
    @else
        <a href="{{ route('report.direct.create') }}" class="mx-cta w-full sm:hidden">
            Buat Laporan Baru
        </a>

        <div class="flex flex-col gap-sm">
            @foreach ($reports as $report)
                <div class="flex flex-col gap-xs">
                    <x-timeline-report-card :report="$report" />
                    @if ($report->status === \App\Models\Report::DITOLAK)
                        <div class="alert-banner py-sm text-[13px]">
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
