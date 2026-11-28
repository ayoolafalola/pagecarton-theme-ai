import { defineConfig } from 'vite';
import preact from '@preact/preset-vite';

// The studio is served by PHP: the built app lives in public/app and the API on the same origin.
export default defineConfig({
  root: 'editor',
  base: '/app/',
  plugins: [preact()],
  build: {
    outDir: '../public/app',
    emptyOutDir: true,
    sourcemap: false,
  },
  server: {
    port: 5173,
    proxy: {
      '/api': 'http://127.0.0.1:8765',
      '/media': 'http://127.0.0.1:8765',
      '/assets': 'http://127.0.0.1:8765',
    },
  },
});
