import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        // Every Vue source file, including Pages/Admin/**, Layouts and Composables.
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
        './resources/js/**/*.ts',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            typography: {
                DEFAULT: {
                    css: {
                        // Tiptap output: keep code blocks readable inside prose.
                        'pre code': { backgroundColor: 'transparent', padding: 0 },
                        'img': { borderRadius: '0.5rem' },
                    },
                },
            },
        },
    },

    plugins: [forms, typography],
};
