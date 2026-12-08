import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  base: './',
  build: {
    outDir: '../assets/tldraw',
    emptyOutDir: true,
    cssCodeSplit: false,
    assetsInlineLimit: 0,
    rollupOptions: {
      input: 'src/main.jsx',
      output: {
        entryFileNames: 'editor-[hash].js',
        chunkFileNames: 'chunk-[name]-[hash].js',
        assetFileNames: 'asset-[name][extname]'
      }
    }
  }
});
