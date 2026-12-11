<?php

namespace App\Support;

use ArrayIterator;
use Countable;
use IteratorAggregate;

/** Hasil berhalaman sederhana; tautan halaman mempertahankan query string saat ini. */
class Paginator implements Countable, IteratorAggregate
{
    public function __construct(
        private array $items,
        private int $total,
        private int $perPage,
        private int $page,
    ) {}

    /** @param callable(int $limit, int $offset): array $fetch */
    public static function make(int $total, int $perPage, callable $fetch): self
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $last = max(1, (int) ceil($total / $perPage));
        $page = min($page, $last);

        return new self($fetch($perPage, ($page - 1) * $perPage), $total, $perPage, $page);
    }

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->items);
    }

    public function items(): array
    {
        return $this->items;
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function first(): mixed
    {
        return $this->items[0] ?? null;
    }

    public function total(): int
    {
        return $this->total;
    }

    public function currentPage(): int
    {
        return $this->page;
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function firstItem(): ?int
    {
        return $this->items ? ($this->page - 1) * $this->perPage + 1 : null;
    }

    public function lastItem(): ?int
    {
        return $this->items ? $this->firstItem() + count($this->items) - 1 : null;
    }

    public function hasPages(): bool
    {
        return $this->lastPage() > 1;
    }

    public function onFirstPage(): bool
    {
        return $this->page <= 1;
    }

    public function hasMorePages(): bool
    {
        return $this->page < $this->lastPage();
    }

    public function url(int $page): string
    {
        $query = array_merge($_GET, ['page' => $page]);

        return strtok(current_url(), '?').'?'.http_build_query($query);
    }

    public function previousPageUrl(): ?string
    {
        return $this->onFirstPage() ? null : $this->url($this->page - 1);
    }

    public function nextPageUrl(): ?string
    {
        return $this->hasMorePages() ? $this->url($this->page + 1) : null;
    }

    public function links(): string
    {
        return $this->hasPages() ? view('partials.pagination', ['paginator' => $this]) : '';
    }
}
