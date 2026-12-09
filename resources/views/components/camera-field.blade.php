@props(['name', 'label', 'hint' => null, 'button' => 'Ambil atau pilih foto', 'required' => true])
@php($error = $errors->first($name))
<div data-camera class="flex flex-col gap-sm">
    <span class="field-label" id="{{ $name }}-label">{{ $label }} @if ($required)<span class="meta">(wajib)</span>@endif</span>
    {{-- Tanpa capture="environment" agar pelapor/teknisi di ponsel maupun laptop bisa memilih file gambar atau memotret langsung. --}}
    <input type="file" name="{{ $name }}" id="{{ $name }}" accept="image/*" class="sr-only" aria-labelledby="{{ $name }}-label" @if ($hint) aria-describedby="{{ $name }}-hint" @endif tabindex="-1">
    <div data-camera-empty @class(['flex flex-col items-center gap-lg rounded-xl border border-dashed px-lg py-xl text-center', 'border-accent bg-accent-container/40' => $error, 'border-outline bg-surface' => ! $error])>
        <x-icon name="photo_camera" class="h-8 w-8 text-on-surface-variant" />
        <div class="mt-xs flex flex-wrap items-center justify-center gap-md">
            <button type="button" class="btn-secondary btn-sm" data-camera-open>{{ $button }}</button>
            <button type="button" class="btn-ghost btn-sm" data-file-pick>Pilih dari file</button>
        </div>
    </div>
    <div data-camera-preview hidden class="flex flex-col gap-sm">
        <img alt="Pratinjau foto yang dipilih" class="aspect-[4/3] w-full rounded-xl border border-outline-variant object-cover" width="400" height="300">
        <div class="flex flex-wrap items-center gap-md pt-xs">
            <button type="button" class="btn-ghost btn-sm" data-camera-open>
                <x-icon name="refresh" class="h-5 w-5" /> Ambil ulang
            </button>
            <button type="button" class="btn-ghost btn-sm" data-file-pick>Ganti file</button>
        </div>
    </div>
    @if ($hint)
        <p id="{{ $name }}-hint" class="meta">{{ $hint }}</p>
    @endif
    @if ($error)
        <p class="field-error" data-camera-error role="alert">{{ $error }}</p>
    @endif
</div>
