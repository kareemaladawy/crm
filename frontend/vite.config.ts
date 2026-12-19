import { fileURLToPath, URL } from 'node:url'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vite'

// https://vite.dev/config/
export default defineConfig({
  plugins: [vue()],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url)),
    },
  },
  // Proxy backend routes so the browser sees one origin (localhost:5173).
  // Sanctum's session/XSRF cookies are scoped to SESSION_DOMAIN=localhost and
  // would be rejected if the SPA talked to crm-backend.test directly.
  server: {
    proxy: Object.fromEntries(
      ['/api', '/sanctum', '/login', '/logout'].map((path) => [
        path,
        {
          target: process.env.BACKEND_URL ?? 'http://crm-backend.test',
          changeOrigin: true,
          // /login is also an SPA page: only forward the POSTs to Laravel.
          bypass: (req) =>
            ['/login', '/logout'].includes(path) && req.method !== 'POST' ? req.url : undefined,
        },
      ]),
    ),
  },
})
