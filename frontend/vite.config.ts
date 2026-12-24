import react from '@vitejs/plugin-react'
import { defineConfig } from 'vitest/config'

// https://vite.dev/config/ — https://vitest.dev/config/
export default defineConfig({
  plugins: [react()],
  test: {
    environment: 'jsdom',
    setupFiles: ['./src/test/setup.ts'],
    include: ['src/**/*.test.{ts,tsx}'],
    // Les tests de bout en bout (frontend/e2e) sont lancés par Playwright, pas par Vitest.
    exclude: ['node_modules', 'dist', 'e2e'],
  },
})
