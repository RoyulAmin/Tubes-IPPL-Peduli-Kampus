import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

// Font Plus Jakarta Sans dimuat melalui Google Fonts di resources/views/partials/theme.blade.php,
// sehingga konfigurasi font bawaan skeleton (Instrument Sans) tidak lagi dipakai.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
