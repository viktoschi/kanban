import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';
import { cpSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

// Excalidraw-Schriften neben das Bundle legen (draw.php setzt EXCALIDRAW_ASSET_PATH),
// damit der Editor sie nicht von esm.sh holt – die CSP erlaubt esm.sh nicht mehr.
const copyExcalidrawFonts = {
  name: 'copy-excalidraw-fonts',
  closeBundle() {
    cpSync(
      fileURLToPath(new URL('./node_modules/@excalidraw/excalidraw/dist/prod/fonts', import.meta.url)),
      fileURLToPath(new URL('../assets/tldraw/fonts', import.meta.url)),
      { recursive: true }
    );
  }
};

export default defineConfig({
  plugins: [react(), copyExcalidrawFonts],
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
