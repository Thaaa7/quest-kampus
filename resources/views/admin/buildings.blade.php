<x-layouts.admin title="Manajemen Gedung" active="buildings" flush-top>
    <x-slot:hero>
        <section class="mx-header py-lg" aria-label="Header Manajemen Gedung">
            <svg class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 text-white/10" viewBox="0 0 200 200" fill="currentColor" aria-hidden="true">
                <circle cx="110" cy="80" r="85" />
            </svg>
            <div class="relative z-10 mx-auto flex max-w-[1280px] flex-wrap items-center justify-between gap-md px-lg lg:px-xl">
                <div class="min-w-0">
                    <h1 class="font-headline text-[20px] font-bold leading-tight text-white sm:text-[24px]">Manajemen Gedung</h1>
                    <p class="mt-[2px] font-caption text-[13px] text-white/80">Tambah, ubah, atau hapus gedung yang belum memiliki ruangan terdaftar.</p>
                </div>
                <a href="{{ route('admin.rooms') }}" class="btn-brand-ghost btn-sm shrink-0">Kelola Ruangan &amp; QR</a>
            </div>
        </section>
    </x-slot:hero>

    <div class="grid items-start gap-xl xl:grid-cols-[1fr_340px]">
        <section class="mx-card min-w-0 overflow-x-auto" aria-label="Daftar gedung kampus">
            <table class="table-stack w-full border-collapse">
                <thead>
                    <tr class="border-b border-outline-variant">
                        <th class="th" scope="col">Kode</th>
                        <th class="th" scope="col">Nama Gedung</th>
                        <th class="th" scope="col">Jumlah Ruangan</th>
                        <th class="th" scope="col">Laporan Terbuka</th>
                        <th class="th text-right" scope="col">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant">
                    @forelse ($buildings as $b)
                        <tr class="hover:bg-surface-hover">
                            <td class="td td-main font-code text-code-sm font-bold text-primary">{{ $b->code }}</td>
                            <td class="td font-label font-semibold text-on-surface" data-label="Nama Gedung">{{ $b->name }}</td>
                            <td class="td font-code text-code-sm" data-label="Ruangan">{{ $b->rooms_count }} ruangan</td>
                            <td class="td font-code text-code-sm" data-label="Laporan Terbuka">{{ $b->open_reports_total }}</td>
                            <td class="td text-right" data-label="Aksi">
                                <div class="inline-flex flex-wrap items-center justify-end gap-xs">
                                    <button type="button" class="btn-secondary btn-sm" data-dialog-open="edit-building-{{ $b->id }}">Ubah</button>
                                    @if ($b->rooms_count === 0)
                                        <form method="POST" action="{{ route('admin.buildings.destroy', $b) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger-outline btn-sm">Hapus</button>
                                        </form>
                                    @else
                                        <span class="meta px-xs" title="Gedung yang masih memiliki ruangan tidak dapat dihapus">Terkunci</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="td py-2xl text-center meta">Belum ada gedung terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <aside class="mx-card sticky top-[84px] flex flex-col gap-md p-lg sm:p-xl">
            <div>
                <h2 class="section-title">Tambah Gedung Baru</h2>
                <p class="meta">Kode gedung otomatis huruf kapital, maksimal 10 karakter.</p>
            </div>
            <form method="POST" action="{{ route('admin.buildings.store') }}" class="flex flex-col gap-md" data-submitting="Menyimpan gedung…">
                @csrf
                <div class="flex flex-col gap-xs">
                    <label for="b_code" class="field-label">Kode gedung</label>
                    <input id="b_code" name="code" value="{{ $errors->building->any() ? old('code') : '' }}" required maxlength="10" placeholder="Contoh: D" @class(['input font-code uppercase', 'input-error' => $errors->building->has('code')])>
                    @if ($errors->building->has('code'))<p class="field-error">{{ $errors->building->first('code') }}</p>@endif
                </div>
                <div class="flex flex-col gap-xs">
                    <label for="b_name" class="field-label">Nama gedung</label>
                    <input id="b_name" name="name" value="{{ $errors->building->any() ? old('name') : '' }}" required maxlength="100" placeholder="Contoh: Gedung D" @class(['input', 'input-error' => $errors->building->has('name')])>
                    @if ($errors->building->has('name'))<p class="field-error">{{ $errors->building->first('name') }}</p>@endif
                </div>
                <button type="submit" class="mx-cta mt-sm w-full">Simpan Gedung Baru</button>
            </form>
        </aside>
    </div>

    <x-slot:after>
        @foreach ($buildings as $b)
            <dialog id="edit-building-{{ $b->id }}" class="dialog" aria-labelledby="edit-b-title-{{ $b->id }}">
                <form method="POST" action="{{ route('admin.buildings.update', $b) }}" class="flex flex-col gap-lg p-xl">
                    @csrf
                    @method('PUT')
                    <div class="flex items-start justify-between gap-md">
                        <h2 id="edit-b-title-{{ $b->id }}" class="section-title">Ubah Gedung {{ $b->code }}</h2>
                        <button type="button" class="btn-icon -mr-sm -mt-sm" data-dialog-close aria-label="Tutup"><x-icon name="close" /></button>
                    </div>
                    <div class="flex flex-col gap-xs">
                        <label for="b_code_{{ $b->id }}" class="field-label">Kode gedung</label>
                        <input id="b_code_{{ $b->id }}" name="code" value="{{ $b->code }}" required maxlength="10" class="input font-code uppercase">
                    </div>
                    <div class="flex flex-col gap-xs">
                        <label for="b_name_{{ $b->id }}" class="field-label">Nama gedung</label>
                        <input id="b_name_{{ $b->id }}" name="name" value="{{ $b->name }}" required maxlength="100" class="input">
                    </div>
                    <div class="flex justify-end gap-sm">
                        <button type="button" class="btn-secondary btn-sm" data-dialog-close>Batal</button>
                        <button type="submit" class="btn-primary btn-sm">Simpan Perubahan</button>
                    </div>
                </form>
            </dialog>
        @endforeach
    </x-slot:after>
</x-layouts.admin>
