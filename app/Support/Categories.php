<?php

namespace App\Support;

/**
 * Kategori kerusakan fasilitas. Ikon memakai nama Material Symbols yang
 * file SVG-nya ada di resources/icons.
 */
class Categories
{
    public const ALL = [
        'ac' => ['label' => 'AC / Pendingin', 'short' => 'AC', 'icon' => 'ac_unit'],
        'listrik' => ['label' => 'Listrik & Lampu', 'short' => 'Listrik', 'icon' => 'lightbulb'],
        'proyektor' => ['label' => 'Proyektor & Layar', 'short' => 'Proyektor', 'icon' => 'slideshow'],
        'furnitur' => ['label' => 'Meja & Kursi', 'short' => 'Meja atau kursi', 'icon' => 'chair'],
        'air' => ['label' => 'Air & Toilet', 'short' => 'Air atau toilet', 'icon' => 'water_drop'],
        'internet' => ['label' => 'Internet / Wi-Fi', 'short' => 'Internet', 'icon' => 'wifi'],
        'pintu' => ['label' => 'Pintu & Jendela', 'short' => 'Pintu atau jendela', 'icon' => 'door_front'],
        'lainnya' => ['label' => 'Lainnya', 'short' => 'Kerusakan ini', 'icon' => 'more_horiz'],
    ];

    public const SYMPTOMS = [
        'ac' => ['AC tidak dingin', 'AC mati total', 'AC menetes / bocor', 'Suara AC berisik'],
        'listrik' => ['Lampu mati / berkedip', 'Stop kontak rusak', 'Saklar tidak berfungsi', 'Kabel terkelupas'],
        'proyektor' => ['Proyektor tidak menyala', 'Tampilan buram / redup', 'Kabel HDMI / VGA rusak', 'Layar tidak bisa turun'],
        'furnitur' => ['Kursi patah / goyah', 'Meja rusak / miring', 'Papan tulis rusak'],
        'air' => ['Keran bocor / rusak', 'Air tidak mengalir', 'Toilet tersumbat', 'Saluran air mampet'],
        'internet' => ['Wi-Fi tidak ada koneksi', 'Sinyal Wi-Fi sangat lemah', 'Kabel LAN / port rusak'],
        'pintu' => ['Kunci / gagang pintu rusak', 'Pintu sulit ditutup', 'Engsel longgar', 'Kaca jendela retak'],
        'lainnya' => ['Kipas angin rusak', 'Speaker / audio bermasalah', 'Lantai licin / tergenang'],
    ];

    public static function keys(): array
    {
        return array_keys(self::ALL);
    }

    public static function symptoms(): array
    {
        return self::SYMPTOMS;
    }

    public static function label(string $key): string
    {
        return self::ALL[$key]['label'] ?? $key;
    }

    public static function short(string $key): string
    {
        return self::ALL[$key]['short'] ?? $key;
    }

    public static function icon(string $key): string
    {
        return self::ALL[$key]['icon'] ?? 'more_horiz';
    }
}
