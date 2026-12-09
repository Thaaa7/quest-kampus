{{-- Stiker 8 x 8 cm kontras tinggi hitam-putih agar mudah dipindai di pintu ruangan. --}}
<div class="sticker mx-auto flex aspect-square w-full max-w-[8cm] flex-col items-center justify-between rounded-sm border-2 border-[#0F172A] bg-white p-[0.5cm] text-center text-[#0F172A]">
    <span class="font-headline text-[14px] font-bold tracking-tight leading-none">Lapor Fasilitas Kampus</span>
    <div class="aspect-square w-[62%] [&>svg]:h-full [&>svg]:w-full" role="img" aria-label="QR code ruangan {{ $room->code }}">{!! $qr !!}</div>
    <div class="flex flex-col items-center gap-[2px]">
        <span class="font-code text-[15px] font-bold leading-none">{{ $room->code }}</span>
        <span class="font-label text-[12px] font-semibold leading-tight">{{ $room->name }}, {{ $room->location() }}</span>
        <span class="font-label text-[11px] leading-tight text-[#475569]">Pindai QR untuk melaporkan kerusakan fasilitas ruangan</span>
    </div>
</div>
