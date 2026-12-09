/** Design System Lapor Fasilitas Kampus v2.0 (Light + Dark DESIGN.md + Lively Wave Tokens). */
import forms from '@tailwindcss/forms';
import containerQueries from '@tailwindcss/container-queries';

const rgb = (name) => `rgb(var(${name}) / <alpha-value>)`;

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                'primary': rgb('--c-primary'),
                'on-primary': rgb('--c-on-solid'),
                'primary-hover': rgb('--c-primary-hover'),
                'primary-container': rgb('--c-primary-container'),
                'on-primary-container': rgb('--c-on-primary-container'),

                'success': rgb('--c-success'),
                'on-success': '#FFFFFF',
                'success-area': rgb('--c-success-area'),
                'success-container': rgb('--c-success-container'),

                'secondary': rgb('--c-warning'),
                'on-secondary': '#FFFFFF',
                'secondary-fill': rgb('--c-warning-fill'),
                'secondary-container': rgb('--c-warning-container'),
                'on-secondary-container': rgb('--c-warning'),

                'accent': rgb('--c-danger'),
                'on-accent': '#FFFFFF',
                'accent-hover': rgb('--c-danger-hover'),
                'accent-container': rgb('--c-danger-container'),
                'on-accent-container': rgb('--c-on-danger-container'),

                'background': rgb('--c-bg-canvas'),
                'sidebar': rgb('--c-bg-sidebar'),
                'on-background': rgb('--c-text-primary'),
                'surface': rgb('--c-bg-surface'),
                'surface-raised': rgb('--c-bg-surface'),
                'surface-inset': rgb('--c-bg-inset'),
                'surface-muted': rgb('--c-bg-muted'),
                'surface-hover': rgb('--c-bg-hover'),
                'on-surface': rgb('--c-text-primary'),
                'on-surface-variant': rgb('--c-text-secondary'),
                'outline': rgb('--c-border-default'),
                'outline-variant': rgb('--c-border-subtle'),
                'meter-empty': rgb('--c-bg-muted'),
                'focus': rgb('--c-primary'),

                'camera-surface': '#121316',
                'on-camera-surface': '#FAF8F4',
                'error': rgb('--c-danger'),
                'on-error': '#FFFFFF',
                'passport': rgb('--c-bg-dark'),
            },
            borderRadius: {
                'none': '0',
                'sm': '4px',
                'DEFAULT': '8px',
                'md': '8px',
                'lg': '12px',
                'xl': '16px',
                '2xl': '20px',
                'full': '9999px',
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
                'sans': ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                'display': ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                'headline': ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                'title': ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                'code': ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                'body': ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                'label': ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                'caption': ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
            },
            fontSize: {
                'display-stopwatch': ['40px', { lineHeight: '46px', fontWeight: '600', letterSpacing: '-0.03em' }],
                'display-stopwatch-mobile': ['32px', { lineHeight: '38px', fontWeight: '600', letterSpacing: '-0.03em' }],
                'display': ['40px', { lineHeight: '46px', fontWeight: '600', letterSpacing: '-0.03em' }],
                'headline': ['26px', { lineHeight: '32px', fontWeight: '600', letterSpacing: '-0.025em' }],
                'title': ['20px', { lineHeight: '26px', fontWeight: '600', letterSpacing: '-0.02em' }],
                'body': ['15px', { lineHeight: '23px' }],
                'label': ['14px', { lineHeight: '20px', fontWeight: '500' }],
                'caption': ['13px', { lineHeight: '18px' }],
                'code': ['14px', { lineHeight: '20px' }],
                'code-sm': ['13px', { lineHeight: '18px' }],
            },
            transitionDuration: {
                'state-change': '140ms',
                'surface-enter': '160ms',
                'surface-exit': '120ms',
            },
            transitionTimingFunction: {
                'state-change': 'ease-out',
                'surface-enter': 'ease-out',
                'surface-exit': 'ease-out',
            },
        },
    },
    plugins: [forms, containerQueries],
};
