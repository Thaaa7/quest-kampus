@php
    use App\Models\Report;
    use App\Support\Format;

    $room = $report->room;
    $supportersTotal = $report->confirmations_count;
    $beforeUrl = route('photo', [$report, 'before']);
    $afterUrl = $report->photo_after ? route('photo', [$report, 'after']) : null;
    $rejectionUrl = $report->photo_rejection ? route('photo', [$report, 'rejection']) : null;
@endphp
<x-layouts.technician :title="'Tiket #'.$report->number" :active="$report->status === Report::SEDANG_DIKERJAKAN ? 'dikerjakan' : ($report->status === Report::SELESAI ? 'selesai' : ($report->status === Report::DITOLAK ? 'ditolak' : 'antrean'))">
    <div class="flex flex-wrap items-center justify-between gap-md">
        <a href="{{ route('technician.queue', ['tab' => $report->status]) }}" class="link inline-flex min-h-[44px] items-center gap-sm no-underline hover:underline">
            <x-icon name="arrow_back" class="h-5 w-5" /> Kembali ke Antrean
        </a>
        <div class="flex items-center gap-sm">
            <span class="font-code text-[15px] font-bold text-on-surface">#{{ $report->number }}</span>
            <x-stamp :status="$report->stamp()" size="lg" />
        </div>
    </div>

    <div class="grid items-start gap-xl lg:grid-cols-[1.15fr_0.85fr]">
        {{-- Kolom Kiri: Info Tiket & Foto Before/After --}}
        <section class="card flex flex-col gap-lg p-lg sm:p-xl">
            <div class="flex flex-wrap items-start justify-between gap-md">
                <div class="flex flex-col gap-xs">
                    <span class="meta flex items-center gap-xs">
                        <x-icon :name="$report->categoryIcon()" class="h-4 w-4" /> {{ $report->categoryLabel() }} · Dilaporkan {{ Format::time($report->created_at) }}
                    </span>
                    <h1 class="font-headline text-[21px] sm:text-[24px] font-bold leading-snug text-on-surface">{{ $report->description }}</h1>
                    <p class="font-label text-label text-on-surface-variant">
                        {{ $room->code }}, {{ $room->name }} · {{ $room->location() }}
                    </p>
                    <a href="{{ route('technician.floorplans.index', ['ruang' => $room->id]) }}" class="mt-xs inline-flex items-center gap-xs self-start link text-[13px]">Lihat di Denah &rarr;</a>
                    <p class="meta mt-xs">Pelapor: <strong>{{ $report->reporter->name }}</strong> ({{ $report->reporter->identifier }}) · {{ $supportersTotal }} pendukung laporan</p>
                </div>
                @if ($report->urgent_at)
                    <div class="flex flex-col items-end">
                        <x-stopwatch :since="$report->urgent_at" :until="$report->resolved_at ?? $report->rejected_at" class="text-[26px] font-bold text-accent" />
                        <span class="meta">durasi prioritas mendesak</span>
                    </div>
                @endif
            </div>

            @if ($report->flagged_at)
                <div class="alert-banner py-sm text-[13px]">
                    <strong>Penanda Sistem:</strong> {{ $report->flagged_reason }}
                </div>
            @endif

            @if ($afterUrl)
                <div class="grid gap-md sm:grid-cols-2">
                    <figure class="flex flex-col gap-xs">
                        <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                                data-lightbox-src="{{ $beforeUrl }}" data-lightbox-before="{{ $beforeUrl }}" data-lightbox-after="{{ $afterUrl }}" data-lightbox-mode="before"
                                data-lightbox-title="Foto Before #{{ $report->number }}" data-lightbox-caption="Before: {{ $report->description }}">
                            <img src="{{ $beforeUrl }}" alt="Foto sebelum perbaikan" class="aspect-[4/3] w-full object-cover">
                            <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><x-icon name="zoom_in" class="h-4 w-4" /> Perbesar</span>
                        </button>
                        <figcaption class="meta">Foto Before</figcaption>
                    </figure>
                    <figure class="flex flex-col gap-xs">
                        <button type="button" class="group relative block overflow-hidden rounded-xl border border-success/40 text-left hover:border-success"
                                data-lightbox-src="{{ $afterUrl }}" data-lightbox-before="{{ $beforeUrl }}" data-lightbox-after="{{ $afterUrl }}" data-lightbox-mode="after"
                                data-lightbox-title="Foto After #{{ $report->number }}" data-lightbox-caption="After: {{ $report->technician_note ?: 'Perbaikan selesai' }}">
                            <img src="{{ $afterUrl }}" alt="Foto setelah diperbaiki" class="aspect-[4/3] w-full object-cover">
                            <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><x-icon name="zoom_in" class="h-4 w-4" /> Perbesar</span>
                        </button>
                        <figcaption class="meta font-semibold text-success">Foto After (Bukti Selesai)</figcaption>
                    </figure>
                </div>
                @if ($report->technician_note)
                    <div class="panel p-md">
                        <span class="meta block">Catatan Perbaikan:</span>
                        <p class="font-label text-label text-on-surface">{{ $report->technician_note }}</p>
                    </div>
                @endif
            @else
                <figure class="flex flex-col gap-xs">
                    <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                            data-lightbox-src="{{ $beforeUrl }}" data-lightbox-title="Foto kerusakan #{{ $report->number }}" data-lightbox-caption="{{ $report->description }}">
                        <img src="{{ $beforeUrl }}" alt="Foto kerusakan dari pelapor" class="aspect-[4/3] w-full object-cover">
                        <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><x-icon name="zoom_in" class="h-4 w-4" /> Perbesar Foto Before</span>
                    </button>
                    <figcaption class="meta">Foto Before dari {{ $report->reporter->name }} ({{ Format::date($report->created_at) }} {{ Format::time($report->created_at) }})</figcaption>
                </figure>
            @endif

            @if ($rejectionUrl)
                <figure class="flex flex-col gap-xs">
                    <img src="{{ $rejectionUrl }}" alt="Foto bukti kondisi lapangan saat pemeriksaan" class="aspect-[4/3] w-full rounded-xl border border-accent/40 object-cover">
                    <figcaption class="meta text-accent">Foto Bukti Kondisi Lapangan</figcaption>
                </figure>
            @endif
        </section>

        {{-- Kolom Kanan: Panel Tindakan Teknisi --}}
        <div class="flex flex-col gap-lg">
            @if ($report->status === Report::MENUNGGU)
                <x-wave-card tone="blue" padding="p-lg sm:p-xl">
                    <div class="flex flex-col gap-md">
                        <h2 class="section-title">1. Mulai Penanganan Tiket</h2>
                        <p class="font-label text-label text-on-surface/80">Ubah status tiket menjadi Sedang Dikerjakan agar pelapor dan admin mengetahui tiket sedang diproses di lapangan.</p>
                        <form method="POST" action="{{ route('technician.start', $report) }}" class="mt-sm" data-submitting="Memulai pekerjaan…">
                            @csrf
                            <button type="submit" class="btn-primary w-full">Mulai Kerjakan</button>
                        </form>
                    </div>
                </x-wave-card>
            @endif

            @if ($report->status === Report::SEDANG_DIKERJAKAN)
                <x-wave-card tone="green" padding="p-lg sm:p-xl">
                    <form id="resolve-form" method="POST" action="{{ route('technician.resolve', $report) }}" enctype="multipart/form-data" class="flex flex-col gap-md" data-require-file="photo_after" data-submitting="Menyimpan penyelesaian…">
                        @csrf
                        <div>
                            <h2 class="section-title text-on-surface">1. Konfirmasi Sudah Diperbaiki</h2>
                            <p class="font-caption text-caption text-on-surface/80 mt-xs">Tombol konfirmasi hanya aktif setelah Anda mengunggah Foto After sebagai bukti perbaikan.</p>
                        </div>

                        @if ($errors->any() && ! $errors->reject->any())
                            <div class="notice-error" role="alert">Unggah Foto After yang valid terlebih dahulu.</div>
                        @endif

                        <x-camera-field name="photo_after" label="Foto Bukti Perbaikan (After)" button="Ambil / Upload Foto After" />

                        <div class="flex flex-col gap-xs">
                            <label for="technician_note" class="field-label">Catatan Perbaikan (opsional)</label>
                            <textarea id="technician_note" name="technician_note" rows="2" maxlength="500" class="input" placeholder="Contoh: Kapasitor AC diganti dan suhu kembali dingin normal">{{ old('technician_note') }}</textarea>
                        </div>

                        <button type="submit" class="btn-primary mt-sm w-full">Konfirmasi Sudah Diperbaiki</button>
                    </form>
                </x-wave-card>
            @endif

            @if ($report->isOpen())
                <x-wave-card tone="red" padding="p-lg sm:p-xl">
                    <form method="POST" action="{{ route('technician.reject', $report) }}" enctype="multipart/form-data" class="flex flex-col gap-md" data-submitting="Menutup laporan…">
                        @csrf
                        <div>
                            <h2 class="section-title text-on-surface">2. Konfirmasi Laporan Bodong / Tidak Valid</h2>
                            <p class="font-caption text-caption text-on-surface/80 mt-xs">Tutup laporan secara langsung bila kerusakan tidak ditemukan di lokasi atau foto tidak sesuai. Keputusan dicatat ke Audit Admin.</p>
                        </div>

                        <div class="flex flex-col gap-xs">
                            <label for="reject_reason" class="field-label">Alasan Penolakan (wajib)</label>
                            <select id="reject_reason" name="reason" required @class(['input', 'input-error' => $errors->reject->has('reason')])>
                                <option value="">Pilih alasan penolakan...</option>
                                @foreach ($rejectReasons as $reason)
                                    <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
                                @endforeach
                            </select>
                            @if ($errors->reject->has('reason'))
                                <p class="field-error">{{ $errors->reject->first('reason') }}</p>
                            @endif
                        </div>

                        <div class="flex flex-col gap-xs">
                            <label for="reject_note" class="field-label">Catatan Pemeriksaan Lapangan (opsional)</label>
                            <textarea id="reject_note" name="technician_note" rows="2" maxlength="500" class="input" placeholder="Contoh: Dicek pukul 13.15, semua unit AC berfungsi normal"></textarea>
                        </div>

                        <div class="flex flex-col gap-xs">
                            <label for="photo_rejection" class="field-label">Foto Bukti Kondisi Lapangan (opsional)</label>
                            <input id="photo_rejection" type="file" name="photo_rejection" accept="image/*" class="input py-xs text-[13px]">
                        </div>

                        <button type="submit" class="btn-danger mt-sm w-full">Tutup sebagai Laporan Bodong</button>
                    </form>
                </x-wave-card>
            @elseif ($report->status === Report::DITOLAK)
                <div class="alert-banner flex flex-col gap-xs">
                    <span class="font-bold">Laporan Ditutup (Bodong / Tidak Valid)</span>
                    <p class="text-[13px]">Alasan: {{ $report->reject_reason }}</p>
                    @if ($report->technician_note)
                        <p class="text-[13px]">Catatan: {{ $report->technician_note }}</p>
                    @endif
                </div>
            @elseif ($report->status === Report::SELESAI)
                <x-wave-card tone="green" padding="p-lg sm:p-xl">
                    <div class="flex flex-col gap-sm">
                        <h2 class="section-title text-on-surface">Perbaikan Telah Selesai</h2>
                        <p class="font-label text-label text-on-surface/80">Ditutup pada {{ Format::longDate($report->resolved_at) }} pukul {{ Format::time($report->resolved_at) }}. Laporan ini otomatis terhitung sebagai kontribusi valid pelapor.</p>
                        <a href="{{ route('technician.queue') }}" class="btn-secondary btn-sm mt-sm self-start">Kembali ke Antrean</a>
                    </div>
                </x-wave-card>
            @endif
        </div>
    </div>

    <x-slot:after>
        <x-camera-dialog />
        <x-photo-lightbox />
    </x-slot:after>
</x-layouts.technician>
