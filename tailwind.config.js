import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// Cool grey for surfaces and text. Keep in step with App\Support\Palette::STEEL.
const steel = {
    50: '#f8f9fb', 100: '#f1f3f6', 200: '#e3e7ed', 300: '#cdd3dd', 400: '#98a2b3', 500: '#667085', 600: '#4a5565', 700: '#3a4350', 800: '#272e38', 900: '#1d222a', 950: '#0b0d10',
};

// Maps a colour name to Filament's CSS variables. color-mix keeps opacity modifiers
// (e.g. bg-primary-50/30) working, because the variables hold complete colour values.
const filamentColor = (name) => Object.fromEntries(
    [50,100,200,300,400,500,600,700,800,900,950].map(shade => [
        shade, `color-mix(in srgb, var(--${name}-${shade}) calc(<alpha-value> * 100%), transparent)`,
    ])
);

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Filament/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: filamentColor('primary'),
                danger: filamentColor('danger'),
                warning: filamentColor('warning'),
                success: filamentColor('success'),
                info: filamentColor('info'),
                gray: steel,
                slate: steel,
            },
        },
    },

    safelist: [
        'hidden',
        'sm:table-cell',
        'sm:hidden',
        'md:table-cell',
        'lg:table-cell',
        'cursor-pointer',
        'opacity-0',
        '-translate-x-2',
        { pattern: /brightness-110/, variants: ['hover'] },
        { pattern: /-translate-y-0\.5/, variants: ['hover'] },
    ],

    plugins: [forms],
};
