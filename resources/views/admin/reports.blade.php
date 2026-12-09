@php
    use App\Models\Report;
    use App\Support\Format;

    $tabs = [
        'ditolak' => ['Ditolak / Bodong', $counts['ditolak']],
        'aktif' => ['Semua Aktif', $counts['aktif']],
        'selesai' => ['Selesai', $counts['selesai']],
    ];
@endphp
<x-layouts.admin title="Audit Laporan" active="reports">
    <header class="flex flex-wrap items-center justify-between gap-md">
        <div>
            <h1 class="font-headline text-headline text-on-surface">Audit Laporan & Peninjauan Bodong</h1>
            <p class="meta">Tinjau laporan yang ditutup teknisi sebagai laporan bodong, pulihkan jika keliru, atau tolak laporan spam aktif.</p>
        </div>
    </header>

    <div class="flex overflow-x-auto no-scrollbar border-b border-outline-variant" role="tablist">
        @foreach ($tabs as $key => [$label, $count])
            <a href="{{ route('admin.reports', ['tab' => $key]) }}" role="tab"
               aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
               @class(['tab', 'tab-active' => $tab === $key])>
                <span>{{ $label }}</span>
                <span class="floating-pill py-0 px-sm text-[11px] font-code">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="grid items-start gap-xl lg:grid-cols-[360px_1fr]">
        {{-- Kolom Kiri: Daftar Laporan --}}
        <section class="flex flex-col gap-sm" aria-label="Daftar laporan untuk diaudit">
            @forelse ($queue as $item)
                @php($isSelected = $selected && $selected->id === $item->id)
                <a href="{{ route('admin.reports', ['tab' => $tab, 'pilih' => $item->number]) }}"
                   @class(['card card-link flex flex-col gap-xs p-md', 'border-primary ring-2 ring-primary/15' => $isSelected])>
                    <div class="flex items-center justify-between gap-xs">
                        <span class="font-code text-code-sm font-bold text-primary">#{{ $item->number }}</span>
                        <x-stamp :status="$item->stamp()" />
                    </div>
                    <p class="font-label text-label font-semibold text-on-surface line-clamp-2">{{ $item->description }}</p>
                    <span class="meta">{{ $item->room->code }} · {{ $item->reporter->name }}</span>
                    @if ($item->reject_reason)
                        <span class="font-caption text-[12px] text-accent">{{ $item->reject_reason }}</span>
                    @elseif ($item->flagged_reason)
                        <span class="font-caption text-[12px] text-secondary">{{ $item->flagged_reason }}</span>
                    @endif
                </a>
            @empty
                <div class="panel p-xl text-center meta">
                    Tidak ada laporan pada tab ini.
                </div>
            @endforelse
        </section>

        {{-- Kolom Kanan: Detail & Aksi Audit --}}
        <section class="card flex flex-col gap-lg p-lg sm:p-xl">
            @if ($selected)
                <div class="flex flex-wrap items-start justify-between gap-md border-b border-outline-variant pb-md">
                    <div>
                        <div class="flex flex-wrap items-center gap-sm mb-xs">
                            <span class="font-code text-[16px] font-bold text-primary">#{{ $selected->number }}</span>
                            <x-stamp :status="$selected->stamp()" size="lg" />
                        </div>
                        <h2 class="font-headline text-[20px] font-bold text-on-surface">{{ $selected->description }}</h2>
                        <p class="meta mt-xs">{{ $selected->room->code }}, {{ $selected->room->name }} · {{ $selected->room->building->name }}</p>
                    </div>
                    <div class="panel px-md py-sm text-right">
                        <span class="meta block">Rekam Jejak Pelapor ({{ $selected->reporter->name }})</span>
                        <span class="font-code text-code-sm font-bold text-success">{{ $history['valid'] }} valid</span>
                        <span class="meta">·</span>
                        <span class="font-code text-code-sm font-bold text-accent">{{ $history['rejected'] }} ditolak</span>
                    </div>
                </div>

                <div class="grid gap-md sm:grid-cols-2">
                    <figure class="flex flex-col gap-xs">
                        <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                                data-lightbox-src="{{ route('photo', [$selected, 'before']) }}"
                                data-lightbox-title="Foto Before #{{ $selected->number }}"
                                data-lightbox-caption="{{ $selected->description }}">
                            <img src="{{ route('photo', [$selected, 'before']) }}" alt="Foto Before dari pelapor" class="aspect-[4/3] w-full object-cover">
                            <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><x-icon name="zoom_in" class="h-4 w-4" /> Perbesar</span>
                        </button>
                        <figcaption class="meta">Foto Before (Pelapor · {{ Format::date($selected->created_at) }})</figcaption>
                    </figure>

                    @if ($selected->photo_rejection || $selected->photo_after)
                        @php($rightPhoto = $selected->photo_after ? route('photo', [$selected, 'after']) : route('photo', [$selected, 'rejection']))
                        <figure class="flex flex-col gap-xs">
                            <button type="button" class="group relative block overflow-hidden rounded-xl border border-outline-variant text-left hover:border-primary"
                                    data-lightbox-src="{{ $rightPhoto }}"
                                    data-lightbox-title="Foto Bukti Teknisi #{{ $selected->number }}">
                                <img src="{{ $rightPhoto }}" alt="Foto bukti teknisi" class="aspect-[4/3] w-full object-cover">
                                <span class="floating-pill absolute bottom-sm right-sm text-[11px]"><x-icon name="zoom_in" class="h-4 w-4" /> Perbesar</span>
                            </button>
                            <figcaption class="meta">{{ $selected->photo_after ? 'Foto After Perbaikan' : 'Foto Bukti Kondisi Lapangan' }}</figcaption>
                        </figure>
                    @else
                        <div class="panel flex items-center justify-center p-lg text-center meta">
                            Tidak ada foto tambahan dari teknisi.
                        </div>
                    @endif
                </div>

                @if ($selected->status === Report::DITOLAK)
                    <div class="alert-banner flex flex-col gap-xs">
                        <span class="font-bold">Laporan Ditutup oleh {{ $selected->rejector?->name ?? 'Sistem' }}</span>
                        <p class="text-[14px]">Alasan: <strong>{{ $selected->reject_reason }}</strong></p>
                        @if ($selected->technician_note)
                            <p class="text-[13px]">Catatan pemeriksaan: {{ $selected->technician_note }}</p>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.reports.restore', $selected) }}" class="panel flex flex-col gap-md p-lg" data-submitting="Memulihkan laporan…">
                        @csrf
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <div>
                            <h3 class="field-label font-semibold">Koreksi Audit: Pulihkan Laporan</h3>
                            <p class="meta">Jika penolakan oleh teknisi dinilai keliru, pulihkan status laporan kembali ke Menunggu agar masuk antrean teknisi.</p>
                        </div>
                        <div class="flex flex-col gap-xs">
                            <label for="audit_note" class="field-label">Catatan Audit (opsional)</label>
                            <input id="audit_note" name="audit_note" maxlength="500" placeholder="Contoh: Kerusakan masih terjadi saat dicek ulang, dipulihkan ke antrean" class="input">
                        </div>
                        <button type="submit" class="btn-primary mt-xs self-start">Pulihkan Laporan ke Antrean</button>
                    </form>
                @elseif ($selected->isOpen())
                    <form method="POST" action="{{ route('admin.reports.reject', $selected) }}" class="panel flex flex-col gap-md p-lg" data-submitting="Menolak laporan…">
                        @csrf
                        <input type="hidden" name="tab" value="{{ $tab }}">
                        <div>
                            <h3 class="field-label font-semibold text-accent">Tindakan Audit: Tolak Laporan Aktif (Spam / Tidak Valid)</h3>
                            <p class="meta">Tutup laporan ini bila terbukti duplikat, palsu, atau tidak relevan.</p>
                        </div>
                        <div class="flex flex-col gap-xs">
                            <label for="admin_reject_reason" class="field-label">Alasan Penolakan</label>
                            <select id="admin_reject_reason" name="reason" required @class(['input', 'input-error' => $errors->reject->has('reason')])>
                                <option value="">Pilih alasan...</option>
                                @foreach ($reasons as $reason)
                                    <option value="{{ $reason }}">{{ $reason }}</option>
                                @endforeach
                            </select>
                            @if ($errors->reject->has('reason'))
                                <p class="field-error">{{ $errors->reject->first('reason') }}</p>
                            @endif
                        </div>
                        <div class="flex flex-col gap-xs">
                            <label for="admin_reject_note" class="field-label">Catatan Audit (opsional)</label>
                            <textarea id="admin_reject_note" name="note" rows="2" maxlength="500" class="input" placeholder="Catatan tambahan audit admin"></textarea>
                        </div>
                        <button type="submit" class="btn-danger mt-xs self-start">Tolak Laporan</button>
                    </form>
                @endif
            @else
                <p class="py-2xl text-center meta">Pilih salah satu laporan di panel kiri untuk melihat detail audit.</p>
            @endif
        </section>
    </div>

    <x-slot:after>
        <x-photo-lightbox />
    </x-slot:after>
</x-layouts.admin>
