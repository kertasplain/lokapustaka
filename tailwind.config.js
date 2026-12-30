import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                perpusnas: {
                    50: '#EEF4FF',
                    100: '#DAE6FF',
                    500: '#1D63D8',
                    600: '#1352B8',
                    700: '#0E3F91',
                    800: '#0B3B8C',
                    900: '#082558',
                    950: '#061B40',
                },
            },
        },
    },

    plugins: [forms, typography],
};
