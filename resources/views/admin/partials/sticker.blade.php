{{-- Stiker 8 x 8 cm. Dipakai di pratinjau admin dan halaman cetak. --}}
<div class="sticker mx-auto flex aspect-square w-full max-w-[8cm] flex-col items-center justify-between border-4 border-ink bg-white p-[0.5cm] text-center text-on-surface">
    <span class="font-headline text-[12px] leading-none text-primary">Kampus Quest</span>
    <div class="aspect-square w-[62%] [&>svg]:h-full [&>svg]:w-full" role="img" aria-label="QR code ruangan {{ $room->code }}">{!! $qr !!}</div>
    <div class="flex flex-col items-center gap-[2px]">
        <span class="font-code text-[16px] leading-none">{{ $room->code }}</span>
        <span class="font-label text-[15px] leading-tight">{{ $room->name }}</span>
        <span class="font-label text-[15px] leading-tight">Ada yang rusak? Pindai untuk melapor.</span>
    </div>
</div>
