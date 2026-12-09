<dialog id="photo-lightbox" class="dialog w-[min(860px,calc(100vw-24px))] overflow-hidden" aria-labelledby="lightbox-title">
    <div class="flex items-center justify-between gap-md border-b border-outline-variant px-lg py-md">
        <h2 id="lightbox-title" class="font-label text-[16px] font-bold">Foto bukti</h2>
        <button type="button" class="btn-icon -mr-sm" data-dialog-close aria-label="Tutup foto">
            <x-icon name="close" />
        </button>
    </div>
    <div id="lightbox-compare" hidden class="flex items-center gap-sm border-b border-outline-variant bg-surface px-lg py-sm">
        <button type="button" class="btn-secondary btn-sm" data-lightbox-tab="before">Before</button>
        <button type="button" class="btn-secondary btn-sm" data-lightbox-tab="after">After</button>
    </div>
    <div class="flex max-h-[68vh] items-center justify-center bg-camera-surface p-sm">
        <img id="lightbox-img" src="" alt="" class="max-h-[64vh] w-auto max-w-full object-contain">
    </div>
    <p id="lightbox-caption" class="meta border-t border-outline-variant px-lg py-md"></p>
</dialog>