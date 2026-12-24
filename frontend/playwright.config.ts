import { defineConfig, devices } from '@playwright/test'

/**
 * Tests de bout en bout (FLEET-002), exécutés contre la stack Docker démarrée :
 * front sur http://localhost:5173, API sur http://localhost:8080.
 *
 * - Dans Docker (service `playwright`, `make e2e`) : `E2E_FORWARD` redirige ces ports
 *   locaux vers les services `frontend` et `nginx` (voir e2e/global-setup.ts), afin que le
 *   navigateur voie les mêmes URL que sur le poste (origine CORS, VITE_API_URL).
 * - Hors Docker : `PLAYWRIGHT_CHROMIUM_PATH` permet d'utiliser un Chromium déjà installé.
 */
const chromiumPath = process.env.PLAYWRIGHT_CHROMIUM_PATH

export default defineConfig({
  testDir: './e2e',
  globalSetup: './e2e/global-setup.ts',
  fullyParallel: true,
  forbidOnly: Boolean(process.env.CI),
  retries: 0,
  reporter: [['list'], ['html', { open: 'never' }]],
  use: {
    baseURL: process.env.E2E_BASE_URL ?? 'http://localhost:5173',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [
    {
      name: 'chromium',
      use: {
        ...devices['Desktop Chrome'],
        ...(chromiumPath ? { launchOptions: { executablePath: chromiumPath } } : {}),
      },
    },
  ],
})
