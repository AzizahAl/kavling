import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    // Path aset relatif agar font & gambar di CSS tetap termuat saat aplikasi berjalan di subfolder (XAMPP /tectona/public)
    base: './',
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
    build: {
        rollupOptions: {
            output: {
                // Tesseract mencari berkas bahasa dengan nama tetap: {lang}.traineddata.gz.
                assetFileNames: (asset) => asset.name === 'eng.traineddata.gz'
                    ? 'assets/[name][extname]'
                    : 'assets/[name]-[hash][extname]',
            },
        },
    },
});
