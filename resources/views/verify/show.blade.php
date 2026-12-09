@php
    use App\Support\Format;
    $info = $certificate?->info();
@endphp
<x-layouts.mobile title="Verifikasi E-Sertifikat" heading="Verifikasi Keaslian E-Sertifikat">
    <form method="GET" action="{{ route('verify') }}" class="mx-card flex flex-col gap-lg p-lg sm:p-xl" data-submitting="Memeriksa nomor seri…">
        <div class="flex flex-col gap-xs">
            <label for="seri" class="field-label">Nomor seri e-sertifikat</label>
            <input id="seri" name="seri" value="{{ $serial }}" required maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Contoh: LFK-M-2026-000001" class="input font-code uppercase">
        </div>
        <button type="submit" class="mx-cta w-full">Cek Keaslian Sertifikat</button>
        <p class="meta">Halaman publik tanpa login. Pengurus BEM dapat memindai QR pada file PDF sertifikat atau mengetikkan nomor serinya.</p>
    </form>

    @if ($serial && $certificate)
        <x-wave-card tone="green" padding="p-lg sm:p-xl" aria-labelledby="result-title">
            <h2 id="result-title" class="sr-only">Hasil verifikasi sertifikat sah</h2>
            <div class="flex flex-wrap items-center justify-between gap-sm mb-md">
                <x-stamp status="valid" size="lg" />
                <span class="pill-muted font-code text-[12px]">{{ $certificate->serial }}</span>
            </div>
            <p class="font-headline text-[22px] font-bold text-on-surface">{{ $certificate->user->name }}</p>
            <p class="font-label text-label text-on-surface-variant mb-lg">
                <span class="font-code">{{ $certificate->user->identifier }}</span> · {{ $certificate->user->faculty ?: 'Sivitas Akademika' }}
            </p>
            <div class="grid grid-cols-2 gap-sm sm:grid-cols-4">
                <div class="rounded-xl border border-outline-variant bg-surface-inset p-md">
                    <span class="meta block">Jenis Kontribusi</span>
                    <span class="font-label text-[13px] font-semibold text-on-surface">{{ $info['label'] ?? $info['name'] }}</span>
                </div>
                <div class="rounded-xl border border-outline-variant bg-surface-inset p-md">
                    <span class="meta block">Laporan Valid</span>
                    <span class="font-code text-[16px] font-bold text-on-surface">{{ $certificate->valid_reports }}</span>
                </div>
                <div class="rounded-xl border border-outline-variant bg-surface-inset p-md">
                    <span class="meta block">Rekomendasi SKP</span>
                    <span class="font-code text-[16px] font-bold text-primary">{{ $info['skp'] }} SKP</span>
                </div>
                <div class="rounded-xl border border-outline-variant bg-surface-inset p-md">
                    <span class="meta block">Tanggal Terbit</span>
                    <span class="font-label text-[13px] font-semibold text-on-surface">{{ Format::date($certificate->issued_at) }}</span>
                </div>
            </div>
        </x-wave-card>
        <p class="meta">Diverifikasi langsung dari basis data Lapor Fasilitas Kampus pada {{ Format::longDate(now()) }} pukul {{ Format::time(now()) }}.</p>
    @elseif ($serial)
        <div class="alert-banner flex flex-col gap-sm" role="alert">
            <div class="flex items-center justify-between gap-sm">
                <span class="font-label text-[15px] font-semibold">Nomor Seri Tidak Terdaftar</span>
                <x-stamp status="notfound" />
            </div>
            <p class="text-[14px]">Nomor seri <span class="font-code font-semibold">{{ $serial }}</span> tidak ditemukan dalam sistem. Periksa kembali penulisan kode atau minta pemilik mengirim file PDF asli.</p>
        </div>
    @endif
</x-layouts.mobile>
