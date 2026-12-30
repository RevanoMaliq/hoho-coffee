import react from '@vitejs/plugin-react';
import { defineConfig } from 'vite';

/* Pratinjau satu berkas: satu skrip dan satu gaya, dengan huruf dan gambar ditanam di dalamnya. Disatukan oleh scripts/pratinjau.mjs. */
export default defineConfig({
    plugins: [react()],
    publicDir: false,
    define: { __PRATINJAU__: 'true' },
    build: {
        target: 'es2022',
        outDir: 'storage/pratinjau',
        emptyOutDir: true,
        cssCodeSplit: false,
        assetsInlineLimit: Number.MAX_SAFE_INTEGER,
        rollupOptions: { input: 'resources/app/pratinjau.tsx', output: { format: 'iife', entryFileNames: 'app.js', assetFileNames: 'app[extname]' } },
    },
});
