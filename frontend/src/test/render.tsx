import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render, type RenderOptions, type RenderResult } from '@testing-library/react'
import type { ReactElement, ReactNode } from 'react'
import { MemoryRouter } from 'react-router'

interface ProvidersOptions extends Omit<RenderOptions, 'wrapper'> {
  /** URL initiale du routeur en mémoire (par défaut « / »). */
  route?: string
}

/**
 * Rend un composant avec les fournisseurs de l'application (TanStack Query, routeur).
 * Un QueryClient neuf par test, sans nouvel essai, pour que les erreurs remontent tout de suite.
 */
export function renderWithProviders(
  ui: ReactElement,
  { route = '/', ...options }: ProvidersOptions = {},
): RenderResult & { queryClient: QueryClient } {
  const queryClient = new QueryClient({
    defaultOptions: { queries: { retry: false }, mutations: { retry: false } },
  })

  function Wrapper({ children }: { children: ReactNode }) {
    return (
      <QueryClientProvider client={queryClient}>
        <MemoryRouter initialEntries={[route]}>{children}</MemoryRouter>
      </QueryClientProvider>
    )
  }

  return { ...render(ui, { wrapper: Wrapper, ...options }), queryClient }
}
