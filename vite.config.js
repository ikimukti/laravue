import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue2';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.dirname(fileURLToPath(import.meta.url));

// Tahap 6: Laravel Mix 5 / webpack 4 -> Vite 7. Vue tetap 2.7 (bukan rewrite Vue 3).
export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/js/styles/index.scss', 'resources/js/app.js'],
      refresh: false,
    }),
    vue(),
  ],
  resolve: {
    alias: [
      // alias lama webpack: @ = resources/js
      { find: /^@\/(.*)$/, replacement: path.resolve(root, 'resources/js') + '/$1' },
      // full build (template compiler di runtime, sama seperti vue$ lama)
      { find: /^vue$/, replacement: 'vue/dist/vue.esm.js' },
      // 'path' Node hanya dipakai untuk resolve path URL; shim posix lokal
      { find: /^path$/, replacement: path.resolve(root, 'resources/js/utils/path-shim.js') },
      { find: /^(fs|file|system)$/, replacement: path.resolve(root, 'resources/js/utils/empty-shim.js') },
    ],
    extensions: ['.js', '.vue', '.json'],
  },
  css: {
    preprocessorOptions: {
      scss: {
        silenceDeprecations: ['import', 'global-builtin', 'color-functions', 'slash-div'],
      },
    },
  },
  build: {
    chunkSizeWarningLimit: 2500,
  },
});
