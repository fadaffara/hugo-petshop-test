import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            // app.js = halaman publik, admin.js = dashboard admin, dashboard.js = dashboard pelanggan
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/admin.js',
                'resources/js/dashboard.js',
            ],
            refresh: true,
        }),
    ],
});
