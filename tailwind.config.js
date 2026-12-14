import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** SecuZorg design system — zie design-system/secuzorg/MASTER.md */
/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    // Locatiekleuren worden dynamisch opgebouwd (loc-{kleur}, dot-{kleur}).
    safelist: [{ pattern: /^(loc|dot)-(blue|green|amber|violet|rose|slate)$/ }],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Source Sans 3 Variable"', ...defaultTheme.fontFamily.sans],
                display: ['"Lexend Variable"', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                ink: {
                    50: '#F3F6FA',
                    100: '#E6EBF2',
                    200: '#CDD6E2',
                    300: '#A9B6C8',
                    400: '#7A8BA3',
                    500: '#566A84',
                    600: '#3E5068',
                    700: '#2B3B52',
                    800: '#1A2B44',
                    900: '#0B1F3A',
                    950: '#071426',
                },
                brand: {
                    50: '#EEF4FB',
                    100: '#D9E6F6',
                    200: '#B3CDEC',
                    300: '#7FA9DC',
                    400: '#4A82C8',
                    500: '#2D6DB9',
                    600: '#1D5EAB',
                    700: '#174C8C',
                    800: '#133D70',
                    900: '#0F2F56',
                },
                sky: {
                    300: '#7CC5F7',
                    400: '#2EA3F2',
                    500: '#1590E0',
                },
                care: {
                    50: '#ECF8F4',
                    100: '#D2EFE5',
                    500: '#16A37F',
                    600: '#0F8A6B',
                    700: '#0C6E56',
                },
                paper: '#F5F7FA',
            },
            borderRadius: {
                xl: '0.875rem',
                '2xl': '1rem',
                '3xl': '1.5rem',
            },
            boxShadow: {
                card: '0 1px 2px rgb(11 31 58 / 0.06), 0 8px 24px -12px rgb(11 31 58 / 0.12)',
                lift: '0 2px 4px rgb(11 31 58 / 0.06), 0 18px 40px -16px rgb(11 31 58 / 0.25)',
            },
            maxWidth: {
                site: '76rem',
            },
        },
    },

    plugins: [forms],
};
