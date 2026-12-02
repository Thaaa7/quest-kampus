{{-- Stiker 8 x 8 cm, selalu putih dengan tinta hitam supaya hasil cetak terbaca kamera. Dipakai di pratinjau admin dan halaman cetak. --}}
<div class="sticker mx-auto flex aspect-square w-full max-w-[8cm] flex-col items-center justify-between rounded-sm border-2 border-[#1A1A1A] bg-white p-[0.5cm] text-center text-[#1A1A1A]">
    <span class="font-headline text-[16px] font-semibold leading-none">Kampus Quest</span>
    <div class="aspect-square w-[62%] [&>svg]:h-full [&>svg]:w-full" role="img" aria-label="QR code ruangan {{ $room->code }}">{!! $qr !!}</div>
    <div class="flex flex-col items-center gap-[2px]">
        <span class="font-code text-[15px] font-bold leading-none">{{ $room->code }}</span>
        <span class="font-label text-[13px] font-semibold leading-tight">{{ $room->name }}, {{ $room->location() }}</span>
        <span class="font-label text-[12px] leading-tight">Ada yang rusak? Pindai untuk melapor.</span>
    </div>
</div>
