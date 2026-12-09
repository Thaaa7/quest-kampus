@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex flex-col gap-sm pt-xs">
        <div class="flex items-center justify-between gap-sm sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="mx-pill cursor-not-allowed opacity-45">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="mx-pill hover:border-primary">Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="mx-pill hover:border-primary">Berikutnya</a>
            @else
                <span class="mx-pill cursor-not-allowed opacity-45">Berikutnya</span>
            @endif
        </div>

        <div class="hidden sm:flex sm:flex-1 sm:items-center sm:justify-between sm:gap-md">
            <p class="meta">
                Menampilkan
                @if ($paginator->firstItem())
                    <span class="font-semibold text-on-surface">{{ $paginator->firstItem() }}</span>
                    sampai
                    <span class="font-semibold text-on-surface">{{ $paginator->lastItem() }}</span>
                @else
                    <span class="font-semibold text-on-surface">{{ $paginator->count() }}</span>
                @endif
                @if (method_exists($paginator, 'total'))
                    dari
                    <span class="font-semibold text-on-surface">{{ $paginator->total() }}</span>
                    data
                @endif
            </p>

            <div class="flex flex-wrap items-center gap-xs">
                @if ($paginator->onFirstPage())
                    <span aria-disabled="true" aria-label="Halaman sebelumnya" class="mx-pill cursor-not-allowed px-sm opacity-45">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="mx-pill px-sm hover:border-primary">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @endif

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span aria-disabled="true" class="mx-pill cursor-default opacity-60">{{ $element }}</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="mx-pill mx-pill-active cursor-default">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="mx-pill hover:border-primary" aria-label="{{ __('Halaman :page', ['page' => $page]) }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="mx-pill px-sm hover:border-primary">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </a>
                @else
                    <span aria-disabled="true" aria-label="Halaman berikutnya" class="mx-pill cursor-not-allowed px-sm opacity-45">
                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                            <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                        </svg>
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
