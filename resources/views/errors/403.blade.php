<x-layouts.mobile title="Akses ditolak" wordmark>
    <section class="flex flex-col gap-md py-2xl">
        <span class="font-code text-code text-on-surface-variant">403</span>
        <h1 class="font-headline text-headline">Halaman ini bukan untuk peran Anda</h1>
        <p class="text-body text-on-surface-variant">Akun Anda tidak memiliki izin membuka halaman ini. Kembali ke beranda sesuai peran Anda.</p>
        <a href="{{ route('home') }}" class="btn-primary mt-sm w-full sm:w-auto sm:self-start">Kembali ke Beranda</a>
    </section>
</x-layouts.mobile>
