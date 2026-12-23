import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

export default defineConfig(({ command }) => ({
  plugins: [vue()],
  // Laravel serves the built files from /ui/. The dev server uses / so that
  // reloading / and /quality works there too.
  base: command === 'build' ? '/ui/' : '/',
  build: { sourcemap: false },
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    proxy: { '/api': 'http://php:8080' },
    // Docker on Windows and macOS does not report file changes in mounted folders.
    watch: { usePolling: true, interval: 500 },
  },
  test: { environment: 'jsdom', restoreMocks: true, unstubGlobals: true },
}))
