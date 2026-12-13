import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                display: ['Montserrat', ...defaultTheme.fontFamily.sans],
            },
            // Public-site design tokens: warm neutral canvas, deep navy ink, LiVCCI blue and gold.
            colors: {
                site: {
                    canvas: '#F7F6F4',
                    card: '#FFFFFF',
                    line: '#E4E1DC',
                    muted: '#6B6760',
                    ink: '#161B33',
                    navy: '#1D2A68',
                    deep: '#121A42',
                    blue: '#1876C3',
                    'blue-dark': '#1460A0',
                    gold: '#F4B223',
                    'gold-dark': '#E0A11B',
                    cream: '#F6EED8',
                },
            },
            borderRadius: {
                base: '.5rem',
            },
            boxShadow: {
                card: '0 1px 2px rgba(22, 27, 51, .04), 0 1px 3px rgba(22, 27, 51, .06)',
            },
        },
    },

    plugins: [forms],
};
