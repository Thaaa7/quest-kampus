<?php

namespace App\Support;

/** Atribut HTML tambahan yang diteruskan ke komponen (pengganti $attributes Blade). */
class Attributes
{
    public function __construct(private array $attrs = []) {}

    /** Kelas bawaan komponen di depan, kelas dari pemanggil di belakang. */
    public function class(array|string $classes): self
    {
        $merged = trim(cls((array) $classes).' '.($this->attrs['class'] ?? ''));

        return new self(['class' => $merged] + $this->attrs);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->attrs[$key] ?? $default;
    }

    public function __toString(): string
    {
        $out = [];
        foreach ($this->attrs as $key => $value) {
            if ($value === true) {
                $out[] = e($key);
            } elseif ($value !== false && $value !== null) {
                $out[] = e($key).'="'.e($value).'"';
            }
        }

        return implode(' ', $out);
    }
}
