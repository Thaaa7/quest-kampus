/** Token gaya Pixel Art (panduan design.md dari pemilik, 1 Desember 2026). */
import forms from '@tailwindcss/forms';
import containerQueries from '@tailwindcss/container-queries';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                // Palet terbatas dari panduan Pixel Art: tinta, putih, biru aksi. Hijau, kuning, merah hanya untuk status HP.
                'ink': '#1A1A1A',
                'primary': '#0066FF',
                'on-primary': '#FFFFFF',
                'primary-hover': '#0052CC',
                'primary-container': '#E5EEFF',
                'on-primary-container': '#0047B3',
                'success': '#007A33',
                'on-success': '#FFFFFF',
                'success-container': '#E3F5E9',
                'secondary': '#8A5A00',
                'on-secondary': '#FFFFFF',
                'secondary-fill': '#F8B800',
                'secondary-container': '#FFF3D6',
                'on-secondary-container': '#8A5A00',
                'accent': '#D82800',
                'on-accent': '#FFFFFF',
                'accent-container': '#FFE8E1',
                'on-accent-container': '#C02400',
                'background': '#FFFFFF',
                'on-background': '#1A1A1A',
                'surface': '#FFFFFF',
                'surface-muted': '#F2F2F2',
                'on-surface': '#1A1A1A',
                'on-surface-variant': '#4A4A4A',
                'outline': '#1A1A1A',
                'outline-variant': '#CCCCCC',
                'meter-empty': '#E0E0E0',
                'camera-surface': '#1A1A1A',
                'on-camera-surface': '#FFFFFF',
                'error': '#D82800',
                'on-error': '#FFFFFF',
            },
            // Sudut kotak: bentuk piksel tidak punya lengkung.
            borderRadius: {
                'none': '0',
                'sm': '0',
                'DEFAULT': '0',
                'md': '0',
                'lg': '0',
                'full': '0',
            },
            spacing: {
                'xs': '4px',
                'sm': '8px',
                'md': '12px',
                'lg': '16px',
                'xl': '24px',
                '2xl': '32px',
                '3xl': '48px',
            },
            fontFamily: {
                // Press Start 2P: judul, tombol, angka. VT323: isi teks. Pixelify Sans dicoba lebih dulu, tapi B, C, dan 5
                // di font itu terbaca seperti 8, 0, dan S, sehingga kode ruangan seperti C-302 jadi ambigu.
                'display': ['"Press Start 2P"', 'ui-monospace', 'monospace'],
                'headline': ['"Press Start 2P"', 'ui-monospace', 'monospace'],
                'title': ['"Press Start 2P"', 'ui-monospace', 'monospace'],
                'code': ['"Press Start 2P"', 'ui-monospace', 'monospace'],
                'body': ['VT323', 'ui-monospace', 'monospace'],
                'label': ['VT323', 'ui-monospace', 'monospace'],
                'caption': ['VT323', 'ui-monospace', 'monospace'],
            },
            // Press Start 2P digambar di grid 8 px: ukuran kelipatan 8 paling tajam.
            fontSize: {
                'display-stopwatch': ['32px', { lineHeight: '40px' }],
                'display-stopwatch-mobile': ['24px', { lineHeight: '32px' }],
                'display': ['24px', { lineHeight: '36px' }],
                'headline': ['16px', { lineHeight: '28px' }],
                'title': ['12px', { lineHeight: '20px' }],
                // VT323 berhuruf kecil: ukurannya dinaikkan supaya setara teks 15 sampai 16 px biasa.
                'body': ['21px', { lineHeight: '26px' }],
                'label': ['20px', { lineHeight: '24px' }],
                'caption': ['18px', { lineHeight: '20px' }],
                'code': ['12px', { lineHeight: '20px' }],
                'code-sm': ['10px', { lineHeight: '16px' }],
            },
            // Gerak piksel: berpindah bertahap, bukan meluncur halus.
            transitionDuration: {
                'state-change': '120ms',
                'surface-enter': '160ms',
                'surface-exit': '120ms',
            },
            transitionTimingFunction: {
                'state-change': 'steps(2, end)',
                'surface-enter': 'steps(3, end)',
                'surface-exit': 'steps(2, end)',
            },
        },
    },
    plugins: [forms, containerQueries],
};
