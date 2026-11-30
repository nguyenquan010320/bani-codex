import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/bani.css', 'resources/js/bani.js'],
            refresh: ['resources/views/**', 'routes/**'],
        }),
    ],
});
