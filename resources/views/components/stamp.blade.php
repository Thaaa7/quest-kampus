@props(['status', 'size' => 'sm'])
@php
    // Label status dan prioritas dari DESIGN.md: teks berwarna di panel gelap dengan garis tepi senada.
    $map = [
        'active' => ['Terbuka', 'border-primary text-primary'],
        'in_progress' => ['Sedang dikerjakan', 'border-secondary text-secondary'],
        'resolved' => ['Selesai', 'border-success text-success'],
        'raid' => ['Raid Boss', 'border-accent text-accent'],
        'rejected' => ['Ditolak', 'border-accent text-accent'],
        'valid' => ['Sertifikat sah', 'border-success text-success'],
        'notfound' => ['Tidak terdaftar', 'border-accent text-accent'],
        'unprinted' => ['Belum dicetak', 'border-secondary text-secondary'],
    ];
    [$label, $colors] = $map[$status] ?? [ucfirst($status), 'border-outline text-on-surface-variant'];
    $sizing = $size === 'lg' ? 'px-md py-xs text-[14px] leading-[20px]' : 'px-sm py-[2px] text-[13px] leading-[18px]';
@endphp
<span {{ $attributes->class(['inline-flex items-center whitespace-nowrap rounded-full border bg-surface-inset font-label font-semibold', $colors, $sizing]) }}>{{ $label }}</span>
