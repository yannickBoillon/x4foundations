import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import App from './App'
import { renderWithProviders } from './test/render'

// Test d'exemple de l'outillage (FLEET-002) : à remplacer avec la page de démo Vite (FLEET-004).
describe('App', () => {
  it('affiche la page d’accueil', () => {
    renderWithProviders(<App />)

    expect(screen.getByRole('heading', { level: 1, name: 'Get started' })).toBeInTheDocument()
  })

  it('incrémente le compteur au clic', async () => {
    const user = userEvent.setup()
    renderWithProviders(<App />)

    await user.click(screen.getByRole('button', { name: /count is 0/i }))

    expect(screen.getByRole('button', { name: /count is 1/i })).toBeInTheDocument()
  })
})
