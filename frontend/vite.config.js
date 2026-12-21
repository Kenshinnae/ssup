import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';
import tailwindcss from '@tailwindcss/vite';

const theme = fileURLToPath(new URL('../app/public/wp-content/themes/ssup-innovation/', import.meta.url));

export default defineConfig({
  base: './',
  publicDir: false,
  plugins: [tailwindcss()],
  resolve: { alias: { '@assets': theme + 'assets' } },
  // WordPress supplies React on Finder and News through the wp-element handle.
  esbuild: { jsxFactory: 'createElement', jsxFragment: 'Fragment' },
  build: {
    outDir: theme + 'dist',
    emptyOutDir: true,
    manifest: 'manifest.json',
    target: 'es2020',
    assetsInlineLimit: 0,
    rollupOptions: {
      input: {
        site: 'src/site.js',
        showcase: 'src/showcase.js',
        cards: 'src/cards.js',
        catalog: 'src/catalog.css',
        technology: 'src/technology.css',
        about: 'src/about.css',
        finder: 'src/finder.jsx',
        news: 'src/news.jsx',
        pages: 'src/pages.js',
      },
    },
  },
});
