<?php extract(\App\Support\View::props($__props, ['status', 'size' => 'sm'])); ?>
<?php
    $map = [
        'menunggu' => ['Menunggu', 'bg-primary-container text-on-primary-container border-primary/25', 'bg-primary'],
        'sedang_dikerjakan' => ['Sedang dikerjakan', 'bg-secondary-container text-secondary border-secondary/25', 'bg-secondary-fill'],
        'selesai' => ['Selesai', 'bg-success-container text-success border-success/25', 'bg-success'],
        'mendesak' => ['Mendesak', 'bg-accent-container text-on-accent-container border-accent/30', 'bg-accent'],
        'ditolak' => ['Ditolak / Bodong', 'bg-accent-container text-on-accent-container border-accent/30', 'bg-accent'],
        'valid' => ['Sertifikat sah', 'bg-success-container text-success border-success/30', 'bg-success'],
        'notfound' => ['Tidak terdaftar', 'bg-accent-container text-on-accent-container border-accent/30', 'bg-accent'],
        'unprinted' => ['Belum dicetak', 'bg-secondary-container text-secondary border-secondary/25', 'bg-secondary-fill'],
        'aktif' => ['Aktif', 'bg-success-container text-success border-success/25', 'bg-success'],
        'nonaktif' => ['Nonaktif', 'bg-accent-container text-on-accent-container border-accent/25', 'bg-accent'],
        'normal' => ['Normal', 'bg-success-container text-success border-success/25', 'bg-success'],
        'ada_laporan' => ['Ada laporan', 'bg-secondary-container text-secondary border-secondary/25', 'bg-secondary-fill'],
    ];
    [$label, $pill, $dot] = $map[$status] ?? [ucfirst(str_replace('_', ' ', (string) $status)), 'bg-surface-inset text-on-surface-variant border-outline-variant', 'bg-outline'];
    $sizing = $size === 'lg' ? 'px-md py-xs text-[13px] leading-[18px]' : 'px-sm py-[3px] text-[12px] leading-[16px]';
?>
<span <?= $attributes->class(['inline-flex items-center gap-[6px] whitespace-nowrap rounded-full border font-label font-medium', $pill, $sizing]) ?>>
    <span class="h-[6px] w-[6px] shrink-0 rounded-full <?= e($dot) ?>" aria-hidden="true"></span><?= e($label) ?>
</span>
