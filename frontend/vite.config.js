import { defineConfig } from 'vite';
import path from 'node:path';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        vue(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '@': path.resolve(import.meta.dirname, 'src'),
        },
    },
    test: {
        environment: 'happy-dom',
        globals: true,
        include: ['src/__tests__/**/*.test.ts'],
    },
    server: {
        port: 5173,
    },
});
