import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        react(),
        laravel({
            input: ['resources/app/main.tsx', 'resources/kelola/kelola.css', 'resources/kelola/kelola.tsx', 'resources/kelola/kasir.tsx', 'resources/kelola/papan.tsx'],
            refresh: ['resources/views/**', 'routes/**'],
        }),
    ],
    define: { __PRATINJAU__: 'false' },
    build: { target: 'es2022', assetsInlineLimit: 0 },
    server: { watch: { ignored: ['**/storage/framework/views/**'] } },
});
