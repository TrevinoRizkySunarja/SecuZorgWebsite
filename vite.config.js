import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    // Vaste hostnaam zodat de Content-Security-Policy de dev-server kan toestaan.
    server: { host: 'localhost' },
});
