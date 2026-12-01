@props(['status', 'size' => 'sm'])
@php
    $map = [
        'active' => ['AKTIF', 'border-primary bg-surface text-primary'],
        'in_progress' => ['DIKERJAKAN', 'border-secondary bg-secondary-container text-secondary'],
        'resolved' => ['SELESAI', 'border-success bg-success text-on-success'],
        'raid' => ['RAID BOSS', 'border-accent bg-accent text-on-accent'],
        'rejected' => ['DITOLAK', 'border-outline bg-surface text-on-surface-variant'],
        'valid' => ['SERTIFIKAT SAH', 'border-success bg-success text-on-success'],
        'notfound' => ['TIDAK TERDAFTAR', 'border-accent bg-accent text-on-accent'],
        'unprinted' => ['BELUM DICETAK', 'border-secondary bg-surface text-secondary'],
    ];
    [$label, $colors] = $map[$status] ?? [strtoupper($status), 'border-outline text-on-surface-variant'];
    $sizing = $size === 'lg' ? 'px-md py-sm text-[10px] leading-[16px]' : 'px-sm py-xs text-[8px] leading-[12px]';
@endphp
<span {{ $attributes->class(['inline-flex items-center whitespace-nowrap border-2 font-display uppercase', $colors, $sizing]) }}>{{ $label }}</span>
