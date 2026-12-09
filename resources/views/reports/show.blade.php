@php
    use App\Models\Report;
    use App\Support\Format;

    $room = $report->room;
    $beforeUrl = route('photo', [$report, 'before']);
    $afterUrl = $report->photo_after ? route('photo', [$report, 'after']) : null;
    $rejectionUrl = $report->photo_rejection ? route('photo', [$report, 'rejection']) : null;
    $backUrl = match ($user->role) {
        \App\Models\User::TEKNISI => route('technician.queue'),
        \App\Models\User::ADMIN => route('admin.reports'),
        default => route('reports.index'),
    };
    $showNumber = $user->role !== \App\Models\User::MAHASISWA;
@endphp
<x-layouts.mobile :title="$showNumber ? 'Laporan #'.$report->number : 'Detail Laporan · '.$room->code" :heading="$showNumber ? '#'.$report->number : 'Detail Laporan'" :code-heading="$showNumber" :subtitle="$room->code.' · '.$room->name" :back="$backUrl" back-label="Kembali">
    @if (session('created'))
        <div class="notice-success flex items-center gap-sm" role="status">
            <x-icon name="check_circle" class="h-5 w-5" />
            <span>Laporan terkirim dan masuk antrean teknisi Sarpras.</span>
        </div>
    @endif

    {{-- Header Status Wave Card --}}
    <x-wave-card :tone="$report->tone()" padding="p-lg sm:p-xl">
        <div class="flex flex-col gap-sm">
            <div class="flex flex-wrap items-center justify-between gap-sm">
                <div class="flex flex-wrap items-center gap-xs">
                    <x-stamp :status="$report->stamp()" size="lg" />
                    @if ($role)
                        <span class="floating-pill">{{ $role }}</span>
                    @endif
                </div>
                <span class="floating-pill font-code text-[12px]">{{ $report->confirmations_count }} konfirmasi</span>
            </div>
            <h2 class="font-headline text-[20px] sm:text-[21px] font-bold leading-snug text-on-surface">{{ $report->description }}</h2>
            <p class="font-label text-label text-on-surface/80">{{ $room->code }}, {{ $room->name }} · {{ $room->location() }}</p>
            <p class="flex items-center gap-xs font-caption text-caption text-on-surface/80">
                <x-icon :name="$report->categoryIcon()" class="h-4 w-4 shrink-0" /> {{ $report->categoryLabel() }} · Dilaporkan oleh {{ $report->reporter->name }}
            </p>
        </div>
    </x-wave-card>

    @if ($report->status === Report::DITOLAK)
        <div class="alert-banner flex flex-col gap-xs" role="alert">
            <span class="font-label text-[15px] font-bold">Laporan Ditutup sebagai Tidak Valid / Bodong</span>
            <p class="text-[14px]">Alasan: <strong>{{ $report->reject_reason }}</strong></p>
            @if ($report->technician_note)
                <p class="text-[13px] opacity-90">Catatan pemeriksaan: {{ $report->technician_note }}</p>
            @endif
            @if ($report->audit_note)
                <p class="text-[13px] opacity-90">Catatan audit admin: {{ $report->audit_note }}</p>
            @endif
            <span class="text-[12px] opacity-80">Laporan berstatus ditolak tidak dihitung ke kuota klaim e-sertifikat.</span>
        </div>
    @endif

    {{-- Foto Bukti Before & After / Lapangan --}}
    <section class="flex flex-col gap-sm" aria-labelledby="foto-bukti-judul">
        <h2 id="foto-bukti-judul" class="section-title">Dokumentasi Foto</h2>
        <div @class(['grid gap-md', 'sm:grid-cols-2' => $afterUrl || $rejectionUrl])>
            <figure class="card flex flex-col gap-xs p-sm">
                <button type="button" class="group relative block overflow-hidden rounded-lg text-left"
                        data-lightbox-src="{{ $beforeUrl }}"
                        @if ($afterUrl) data-lightbox-before="{{ $beforeUrl }}" data-lightbox-after="{{ $afterUrl }}" data-lightbox-mode="before" @endif
                        data-lightbox-title="{{ $showNumber ? 'Foto Before #'.$report->number : 'Foto Before · '.$room->code }}"
                        data-lightbox-caption="Before: {{ $report->description }}">
                    <img src="{{ $beforeUrl }}" alt="Foto kondisi sebelum perbaikan" class="aspect-[4/3] w-full rounded-lg object-cover">
                    <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><x-icon name="zoom_in" class="h-4 w-4" /> Perbesar</span>
                </button>
                <figcaption class="px-xs pb-xs meta font-medium">Foto Before · {{ Format::time($report->created_at) }} ({{ Format::date($report->created_at) }})</figcaption>
            </figure>

            @if ($afterUrl)
                <figure class="card flex flex-col gap-xs border-success/40 p-sm">
                    <button type="button" class="group relative block overflow-hidden rounded-lg text-left"
                            data-lightbox-src="{{ $afterUrl }}"
                            data-lightbox-before="{{ $beforeUrl }}"
                            data-lightbox-after="{{ $afterUrl }}"
                            data-lightbox-mode="after"
                            data-lightbox-title="{{ $showNumber ? 'Foto After #'.$report->number : 'Foto After · '.$room->code }}"
                            data-lightbox-caption="After: {{ $report->technician_note ?: 'Perbaikan selesai' }}">
                        <img src="{{ $afterUrl }}" alt="Foto bukti setelah diperbaiki" class="aspect-[4/3] w-full rounded-lg object-cover">
                        <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><x-icon name="zoom_in" class="h-4 w-4" /> Perbesar</span>
                    </button>
                    <figcaption class="px-xs pb-xs meta font-medium text-success">Foto After · Selesai {{ Format::date($report->resolved_at) }}</figcaption>
                </figure>
            @elseif ($rejectionUrl)
                <figure class="card flex flex-col gap-xs border-accent/40 p-sm">
                    <button type="button" class="group relative block overflow-hidden rounded-lg text-left"
                            data-lightbox-src="{{ $rejectionUrl }}"
                            data-lightbox-title="{{ $showNumber ? 'Foto Bukti Lapangan #'.$report->number : 'Foto Bukti Lapangan · '.$room->code }}"
                            data-lightbox-caption="{{ $report->reject_reason }}">
                        <img src="{{ $rejectionUrl }}" alt="Foto bukti kondisi lapangan saat pemeriksaan" class="aspect-[4/3] w-full rounded-lg object-cover">
                        <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><x-icon name="zoom_in" class="h-4 w-4" /> Perbesar</span>
                    </button>
                    <figcaption class="px-xs pb-xs meta font-medium text-accent">Foto Pemeriksaan Lapangan</figcaption>
                </figure>
            @endif
        </div>
    </section>

    {{-- Linimasa Penanganan --}}
    <section class="card flex flex-col gap-md p-lg" aria-labelledby="linimasa-judul">
        <h2 id="linimasa-judul" class="section-title">Linimasa Penanganan</h2>
        <ol class="flex flex-col gap-md border-l-2 border-outline-variant pl-lg">
            <li class="relative">
                <span class="absolute -left-[23px] top-[5px] h-2.5 w-2.5 rounded-full bg-primary"></span>
                <p class="font-label text-label font-semibold text-on-surface">Laporan Dibuat</p>
                <p class="meta">{{ Format::longDate($report->created_at) }} · {{ Format::time($report->created_at) }} oleh {{ $report->reporter->name }}</p>
            </li>
            @if ($report->is_urgent && $report->urgent_at)
                <li class="relative">
                    <span class="absolute -left-[23px] top-[5px] h-2.5 w-2.5 rounded-full bg-accent"></span>
                    <p class="font-label text-label font-semibold text-accent">Naik ke Prioritas Mendesak</p>
                    <p class="meta">{{ Format::longDate($report->urgent_at) }} · {{ Format::time($report->urgent_at) }} (mencapai ambang konfirmasi)</p>
                </li>
            @endif
            @if ($report->started_at)
                <li class="relative">
                    <span class="absolute -left-[23px] top-[5px] h-2.5 w-2.5 rounded-full bg-secondary-fill"></span>
                    <p class="font-label text-label font-semibold text-on-surface">Mulai Dikerjakan Teknisi</p>
                    <p class="meta">{{ Format::longDate($report->started_at) }} · {{ Format::time($report->started_at) }} {{ $report->technician ? 'oleh '.$report->technician->name : '' }}</p>
                </li>
            @endif
            @if ($report->resolved_at)
                <li class="relative">
                    <span class="absolute -left-[23px] top-[5px] h-2.5 w-2.5 rounded-full bg-success"></span>
                    <p class="font-label text-label font-semibold text-success">Selesai Diperbaiki</p>
                    <p class="meta">{{ Format::longDate($report->resolved_at) }} · {{ Format::time($report->resolved_at) }} (durasi {{ Format::duration($report->ageSeconds()) }})</p>
                </li>
            @endif
            @if ($report->rejected_at)
                <li class="relative">
                    <span class="absolute -left-[23px] top-[5px] h-2.5 w-2.5 rounded-full bg-accent"></span>
                    <p class="font-label text-label font-semibold text-accent">Ditutup sebagai Laporan Bodong</p>
                    <p class="meta">{{ Format::longDate($report->rejected_at) }} · {{ Format::time($report->rejected_at) }} {{ $report->rejector ? 'oleh '.$report->rejector->name : '' }}</p>
                </li>
            @endif
        </ol>
        @if ($report->technician_note && $report->status === Report::SELESAI)
            <div class="panel p-md">
                <span class="meta block">Catatan Teknisi:</span>
                <p class="font-label text-label text-on-surface mt-[2px]">{{ $report->technician_note }}</p>
            </div>
        @endif
    </section>

    <x-slot:after>
        <x-photo-lightbox />
    </x-slot:after>
</x-layouts.mobile>
