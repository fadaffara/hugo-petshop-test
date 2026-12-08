import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                // Palet Hugo Petshop: krem hangat, putih, hitam #18181B, aksen kuning-oranye #F59E0B
                cream: { DEFAULT: '#FAF7F2', 50: '#FFFCF7', 100: '#F4EFE6', 200: '#EAE3D6', 300: '#DCD3C3' },
                ink: { DEFAULT: '#18181B', soft: '#3F3F46' },
                hugo: { DEFAULT: '#F59E0B', soft: '#FEF3C7', muda: '#FDE68A', tua: '#B45309' },
                garis: '#E7E5E4',
            },
            fontFamily: {
                sans: ['Outfit', ...defaultTheme.fontFamily.sans],
                display: ['"Bricolage Grotesque"', 'Outfit', ...defaultTheme.fontFamily.sans],
            },
            boxShadow: {
                kartu: '0 1px 2px rgba(24,24,27,.04), 0 8px 24px -12px rgba(24,24,27,.12)',
            },
        },
    },

    plugins: [forms],
};
