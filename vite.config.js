/** @studio Daniel-OD · https://github.com/Daniel-OD/Julius-Fitness-Gym */
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/reception-scan.js',
                'resources/js/kiosk-scan.js',
                'resources/js/desk-scanner.js',
                'resources/js/barcode-scanner.js',
                'resources/js/staff-install.js',
                'resources/css/filament/admin/theme.css',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
