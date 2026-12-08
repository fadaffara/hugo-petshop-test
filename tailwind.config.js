import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                // Palet "mandi busa": aqua pucat, teal laguna, pink bantalan kaki, kuning mentega
                bubble: { DEFAULT: '#E4F3F0', 50: '#F4FAF8', 200: '#CFE9E4' },
                lagoon: { DEFAULT: '#0F4C5C', 100: '#D5E6EA', 600: '#176074', 700: '#0B3944' },
                ink: '#10262B',
                pawpad: { DEFAULT: '#CF3160', dark: '#A9244C', soft: '#FBDDE5' },
                butter: { DEFAULT: '#FFE9A8', deep: '#F4C95D' },
                // Tema dashboard (admin & pelanggan): latar krem hangat. Hitam = zinc-900 (#18181B), aksen = amber-500 (#F59E0B)
                cream: { DEFAULT: '#FAF7F2', 100: '#F4EFE6', 200: '#EAE3D6' },
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                display: ['"Bricolage Grotesque"', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
