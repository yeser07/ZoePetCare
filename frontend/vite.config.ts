import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue()],
  server: {
    /**
     * Mismo origen que el SPA → las cookies HttpOnly (access/refresh) se envían en GET/POST.
     * Sin proxy, localhost:5173 → 127.0.0.1:8000 es cross-site y SameSite=Lax no manda cookies.
     */
    proxy: {
      '/api': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
      '/sanctum': {
        target: 'http://127.0.0.1:8000',
        changeOrigin: true,
      },
    },
  },
});
