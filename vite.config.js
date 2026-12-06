import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';
import path from 'path';

export default defineConfig({
  plugins: [vue(), tailwindcss()],
  server: {
    // Saat `npm run dev`, panggilan /api diteruskan ke Laravel (php artisan serve) agar cookie sesi satu origin.
    proxy: { '/api': { target: 'http://127.0.0.1:8000' } },
  },
  resolve: {
    alias: {
      '@': path.resolve(__dirname, './src'),
    },
  },
});
