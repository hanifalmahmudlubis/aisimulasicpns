import { fileURLToPath } from 'node:url'
import tailwindcss from '@tailwindcss/vite'
import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

const api = process.env.VITE_API_TARGET ?? 'http://localhost:8000'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  resolve: { alias: { '@': fileURLToPath(new URL('./src', import.meta.url)) } },
  // Satu asal dengan API agar cookie sesi Sanctum bekerja tanpa CORS.
  server: { proxy: { '/api': api, '/sanctum': api, '/storage': api } },
  preview: { proxy: { '/api': api, '/sanctum': api, '/storage': api } },
})
