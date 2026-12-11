<?php

namespace App\Support;

use RuntimeException;

/**
 * Perender tampilan PHP biasa di resources/views. Komponen ada di views/components,
 * dengan "slot" yang ditangkap lewat output buffering.
 */
class View
{
    private static array $stack = [];

    public static function render(string $name, array $data = []): string
    {
        $file = resource_path('views/'.str_replace('.', '/', $name).'.php');
        if (! is_file($file)) {
            throw new RuntimeException("Tampilan {$name} tidak ditemukan.");
        }

        return self::capture($file, $data);
    }

    private static function capture(string $__file, array $__data): string
    {
        $errors = errors();
        extract($__data, EXTR_SKIP);
        $level = ob_get_level();
        ob_start();
        try {
            require $__file;
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }

        return ob_get_clean();
    }

    public static function component(string $name, array $props = [], array $slots = []): string
    {
        $file = resource_path('views/components/'.str_replace('.', '/', $name).'.php');
        if (! is_file($file)) {
            throw new RuntimeException("Komponen {$name} tidak ditemukan.");
        }

        return self::capture($file, $slots + ['slot' => '', '__props' => $props]);
    }

    /**
     * Ambil prop yang dideklarasikan komponen; sisanya menjadi $attributes.
     * $declared: ['title', 'tone' => 'blue'] (tanpa kunci = wajib, tanpa nilai bawaan).
     */
    public static function props(array $given, array $declared): array
    {
        $out = [];
        foreach ($declared as $key => $default) {
            if (is_int($key)) {
                [$key, $default] = [$default, null];
            }
            $kebab = strtolower(preg_replace('/[A-Z]/', '-$0', $key));
            foreach ([$key, $kebab] as $candidate) {
                if (array_key_exists($candidate, $given)) {
                    $default = $given[$candidate];
                    unset($given[$candidate]);
                }
            }
            $out[$key] = $default;
        }
        $out['attributes'] = new Attributes($given);

        return $out;
    }

    public static function open(string $name, array $props): void
    {
        self::$stack[] = ['name' => $name, 'props' => $props, 'slots' => [], 'current' => null];
        ob_start();
    }

    public static function startSlot(string $name): void
    {
        self::$stack[array_key_last(self::$stack)]['current'] = $name;
        ob_start();
    }

    public static function endSlot(): void
    {
        $top = &self::$stack[array_key_last(self::$stack)];
        $top['slots'][$top['current']] = ob_get_clean();
        $top['current'] = null;
    }

    public static function close(): string
    {
        $content = ob_get_clean();
        $top = array_pop(self::$stack);

        return self::component($top['name'], $top['props'], $top['slots'] + ['slot' => $content]);
    }
}
