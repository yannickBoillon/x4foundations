# FLEET-002 — Outillage de tests front (Vitest et Playwright)

Statut : terminée
Priorité : haute
Périmètre : front

## Contexte
Vitest, Testing Library et Playwright ne sont pas installés. Chaque écran d'administration
(FLEET-004 et suivantes) doit être recetté par des tests de composants et des tests de bout en
bout. Cette story installe l'outillage, sans écran métier.

## Récit
En tant que QA, je veux lancer des tests de composants et des tests de bout en bout du front
dans Docker afin de vérifier les écrans d'administration de façon reproductible.

## Règles métier
- Tests de composants : `docker compose exec frontend npx vitest run`.
- Tests de bout en bout : `make e2e` (service Docker `playwright`), exécutés contre le
  front (port 5173) et l'API (port 8080) de la stack Docker, avec au moins le navigateur Chromium.
- Les tests de bout en bout sont rangés dans `frontend/e2e/`.
- Les deux commandes sont aussi disponibles dans le `Makefile` (`make test-front`, `make e2e`).
- Le lint (`npm run lint`) et le build (`npm run build`) restent au vert, fichiers de test compris.

## Permissions
Aucune.

## Critères d'acceptation
Scénario : tests de composants
  Étant donné un test d'exemple qui affiche un composant et vérifie un texte
  Quand je lance `make test-front`
  Alors Vitest s'exécute et se termine avec le code de sortie 0

Scénario : test de bout en bout
  Étant donné la stack Docker démarrée
  Et un test d'exemple qui ouvre la page d'accueil du front
  Quand je lance `make e2e`
  Alors Playwright s'exécute dans Chromium et se termine avec le code de sortie 0

Scénario : échec détecté
  Étant donné un test volontairement faux
  Quand je lance la commande correspondante
  Alors elle se termine avec un code de sortie différent de 0
  (le test volontairement faux est retiré ensuite)

Scénario : qualité
  Quand je lance `npm run lint` puis `npm run build`
  Alors les deux commandes réussissent

## Contrat d'API
Sans objet.

## Hors périmètre
- Tests des écrans métier (écrits dans chaque story).
- Intégration continue.
- Tests de régression visuelle.

## Notes de réalisation (dev-front)

### Installé (devDependencies de `frontend/`)
`vitest` 5, `jsdom`, `@testing-library/react`, `@testing-library/dom`, `@testing-library/jest-dom`,
`@testing-library/user-event`, `@playwright/test` (version **figée** à 1.66.1, identique au tag de
l'image Docker `mcr.microsoft.com/playwright:v1.66.1-noble` : les deux se mettent à jour ensemble).

### Tests de composants (Vitest)
- Configuration dans `frontend/vite.config.ts` (bloc `test`) : environnement jsdom, fichiers
  `src/**/*.test.{ts,tsx}`, `e2e/` exclu.
- `src/test/setup.ts` : matchers jest-dom et démontage après chaque test.
- `src/test/render.tsx` : `renderWithProviders()` (QueryClient sans nouvel essai + `MemoryRouter`).
- Exemple : `src/App.test.tsx` (à remplacer avec la page de démo en FLEET-004).
- Commandes : `make test-front` = `docker compose exec frontend npx vitest run` (aussi `npm test`,
  `npm run test:watch`).

### Tests de bout en bout (Playwright)
- **Écart avec la règle métier** : la commande n'est pas `docker compose exec frontend npx playwright
  test`. L'image du service `frontend` est Alpine (musl) et ne peut pas faire tourner les navigateurs
  Playwright. Un service dédié `playwright` (image officielle, profil `e2e`, donc jamais démarré par
  `make up`) monte `./frontend` et lance les tests :
  `make e2e` = `docker compose run --rm playwright npx playwright test` (options : `make e2e c="--grep accueil"`).
- Le navigateur doit voir les mêmes URL que sur le poste (`http://localhost:5173` pour le front,
  `http://localhost:8080` pour l'API, origine CORS autorisée). `E2E_FORWARD` (défini dans
  `compose.yaml`) fait ouvrir par `e2e/global-setup.ts` des relais TCP `localhost:5173 → frontend:5173`
  et `localhost:8080 → nginx:80` dans le conteneur. Hors Docker, la variable est absente et rien n'est relayé.
- Configuration : `frontend/playwright.config.ts` (projet Chromium, rapports `list` + HTML dans
  `playwright-report/`, trace et capture en cas d'échec dans `test-results/`, ignorés par git).
- Exemple : `e2e/home.spec.ts` (ouvre la page d'accueil, vérifie le titre principal).
- Prérequis : stack démarrée (`make up`). Au premier `make e2e`, Docker télécharge l'image (~2 Go).
- Hors Docker (optionnel) : `PLAYWRIGHT_CHROMIUM_PATH=/chemin/vers/chrome npx playwright test` depuis
  `frontend/` pour utiliser un Chromium déjà installé.

### Vérifié pendant le développement
- `make test-front` : 2 tests passent, code 0. `make e2e` : 1 test passe dans Chromium, code 0.
- Test volontairement faux (retiré ensuite) : `make test-front` et `make e2e` sortent en erreur (code ≠ 0).
- Depuis le navigateur du service `playwright`, `fetch('http://localhost:8080/api')` répond (relais vérifié).
- Erreur de type volontaire dans un test (`src/` et `e2e/`) : `tsc -b` échoue, donc le build couvre les tests.
- `npm run lint` et `npm run build` : verts.
- Sécurité : vite monté de 8.3.x à 8.4.6 (`^8.4.6`) pour corriger GHSA-p4f5-76q4-ffq7 ; `npm audit` : 0 vulnérabilité. Lint, build, `make test-front`, `make e2e` relancés au vert, front recréé (http://localhost:5173 → 200).
- Écart sur la commande e2e (service `playwright` dédié) accepté par le lead.
