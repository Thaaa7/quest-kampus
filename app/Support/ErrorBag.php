<?php

namespace App\Support;

/** Pesan error validasi per "bag" (default, reject, pin, ...), dipakai di view sebagai $errors. */
class ErrorBag
{
    public function __construct(private array $bags = [], private string $name = 'default') {}

    public function getBag(string $name): self
    {
        return new self($this->bags, $name);
    }

    public function __get(string $name): self
    {
        return $this->getBag($name);
    }

    private function messages(): array
    {
        return $this->bags[$this->name] ?? [];
    }

    public function has(string $key): bool
    {
        return ! empty($this->messages()[$key]);
    }

    public function first(?string $key = null): ?string
    {
        if ($key === null) {
            return $this->all()[0] ?? null;
        }

        return $this->messages()[$key][0] ?? null;
    }

    public function get(string $key): array
    {
        return $this->messages()[$key] ?? [];
    }

    public function any(): bool
    {
        return $this->messages() !== [];
    }

    public function all(): array
    {
        return array_merge(...array_values($this->messages()) ?: [[]]);
    }

    public function count(): int
    {
        return count($this->all());
    }
}
