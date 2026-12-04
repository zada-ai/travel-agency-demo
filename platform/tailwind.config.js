import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
            // Brand font (Outfit) — matches the Filament admin.
            fontFamily: {
                sans: ['Outfit', ...defaultTheme.fontFamily.sans],
                outfit: ['Outfit', ...defaultTheme.fontFamily.sans],
            },
            // 3-colour professional palette: brand (teal), accent (amber), dark (slate).
            colors: {
                brand: {
                    50: '#f0fdfa', 100: '#ccfbf1', 200: '#99f6e4', 300: '#5eead4',
                    400: '#2dd4bf', 500: '#14b8a6', 600: '#0f766e', 700: '#0f766e',
                    800: '#115e59', 900: '#134e4a', DEFAULT: '#0f766e',
                },
                accent: {
                    50: '#fffbeb', 100: '#fef3c7', 300: '#fcd34d', 400: '#fbbf24',
                    500: '#f59e0b', 600: '#d97706', 700: '#b45309', DEFAULT: '#f59e0b',
                },
                ink: {
                    50: '#f8fafc', 100: '#f1f5f9', 200: '#e2e8f0', 400: '#94a3b8',
                    600: '#475569', 700: '#334155', 800: '#1e293b', 900: '#0f172a',
                    DEFAULT: '#0f172a',
                },
            },
        },
    },

    plugins: [forms],
};
