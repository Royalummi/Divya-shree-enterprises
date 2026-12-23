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
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                stonecanvas: '#F7F6F2',
                pedestal: '#F1EFE9',
                hairline: '#E4E1D8',
                obsidian: '#111315',
                terracotta: {
                    DEFAULT: '#EA580C',
                    hover: '#C2410C',
                },
            },
        },
    },

    plugins: [forms],
};
