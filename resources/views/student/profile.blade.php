@php
    use App\Support\Format;
@endphp
<x-layouts.mobile title="Profil & E-Sertifikat" heading="Profil & E-Sertifikat" nav="profil" wide>
    {{-- Kartu Identitas Pelapor --}}
    <section class="card flex flex-wrap items-center justify-between gap-lg p-lg sm:p-xl">
        <div class="flex items-center gap-lg">
            <x-avatar :user="$user" size="lg" />
            <div>
                <h2 class="font-headline text-[22px] font-bold text-on-surface">{{ $user->name }}</h2>
                <p class="font-code text-code-sm text-on-surface-variant">{{ $user->identifier }} · {{ $user->faculty ?: 'Sivitas Akademika' }}</p>
            </div>
        </div>
        <span class="floating-pill text-primary">Akun Aktif</span>
    </section>

    {{-- 3 Kartu KPI Mini Tinted --}}
    <div class="grid grid-cols-1 gap-md sm:grid-cols-3">
        <x-kpi-wave-card tone="green" icon="check_circle" label="Laporan Valid Selesai" :value="$validReports" unit="laporan" />
        <x-kpi-wave-card tone="blue" icon="assignment" label="Laporan Aktif" :value="$activeReports" unit="tiket" />
        <x-kpi-wave-card tone="amber" icon="groups" label="Konfirmasi Diberikan" :value="$confirmationsCount" unit="dukungan" />
    </div>

    {{-- Daftar E-Sertifikat Kontribusi --}}
    <section class="flex flex-col gap-md" aria-labelledby="klaim-sertifikat-judul">
        <div>
            <h2 id="klaim-sertifikat-judul" class="section-title">Klaim E-Sertifikat Kontribusi</h2>
            <p class="meta">Sertifikat dihitung berdasarkan jumlah laporan kerusakan milik Anda yang berhasil diselesaikan teknisi.</p>
        </div>

        <div class="grid gap-lg md:grid-cols-2">
            @foreach ($certificateTypes as $key => $info)
                @php
                    $cert = $certificates->get($key);
                    $required = $info['min_valid_reports'];
                    $progress = min(100, (int) round(($validReports / max(1, $required)) * 100));
                    $eligible = $validReports >= $required;
                    $remaining = max(0, $required - $validReports);
                @endphp
                <x-wave-card :tone="$cert ? 'green' : 'blue'" padding="p-lg sm:p-xl" class="flex flex-col justify-between gap-lg">
                    <div class="flex items-start justify-between gap-sm">
                        <div>
                            <span class="font-code text-[12px] font-bold text-on-surface/80">REKOMENDASI {{ $info['skp'] }} SKP</span>
                            <h3 class="font-headline text-[20px] font-bold text-on-surface mt-xs">{{ $info['name'] }}</h3>
                            <p class="font-label text-[13px] text-on-surface/80 mt-xs">Syarat minimal {{ $required }} laporan valid selesai</p>
                        </div>
                        @if ($cert)
                            <x-stamp status="valid" />
                        @else
                            <span class="floating-pill font-code">{{ min($validReports, $required) }} / {{ $required }}</span>
                        @endif
                    </div>

                    @if ($cert)
                        <div class="rounded-xl border border-outline-variant/60 bg-surface/95 p-lg flex flex-col gap-xs">
                            <span class="meta">Nomor Seri Terbit</span>
                            <span class="font-code text-[14px] font-bold text-on-surface">{{ $cert->serial }}</span>
                            <span class="meta">Diterbitkan {{ Format::longDate($cert->issued_at) }} · {{ $cert->valid_reports }} laporan valid</span>
                        </div>
                        <div class="mt-xs flex flex-col gap-md sm:flex-row">
                            <a href="{{ route('certificate.pdf', $cert) }}" class="btn-primary flex-1">
                                <x-icon name="download" class="h-5 w-5" /> Unduh PDF Sertifikat
                            </a>
                            <a href="{{ route('verify.show', $cert->serial) }}" class="btn-secondary">Verifikasi</a>
                        </div>
                    @else
                        <div class="flex flex-col gap-sm">
                            <div class="flex justify-between font-code text-[12px] text-on-surface/80">
                                <span>Progres: {{ min($validReports, $required) }}/{{ $required }} laporan</span>
                                <span>{{ $progress }}%</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-surface/80">
                                <div class="h-full rounded-full bg-primary transition-all" style="width: {{ $progress }}%"></div>
                            </div>
                        </div>
                        @if ($eligible)
                            <form method="POST" action="{{ route('certificate.claim', $key) }}" class="mt-xs" data-submitting="Menerbitkan sertifikat…">
                                @csrf
                                <button type="submit" class="btn-primary w-full">
                                    <x-icon name="workspace_premium" class="h-5 w-5" /> Klaim E-Sertifikat Sekarang
                                </button>
                            </form>
                        @else
                            <button type="button" disabled class="btn-secondary mt-xs w-full opacity-75">
                                Butuh {{ $remaining }} laporan valid selesai lagi
                            </button>
                        @endif
                    @endif
                </x-wave-card>
            @endforeach
        </div>
    </section>
</x-layouts.mobile>
