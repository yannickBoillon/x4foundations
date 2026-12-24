import { expect, test } from '@playwright/test'

// Test d'exemple de l'outillage (FLEET-002) : à adapter quand la page de démo Vite sera remplacée (FLEET-004).
test('la page d’accueil du front s’affiche', async ({ page }) => {
  await page.goto('/')

  await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
})
