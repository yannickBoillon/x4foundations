# Recette FLEET-002 — validée

Recette du 2026-12-24, stack Docker démarrée. 4 critères sur 4 validés, aucun bug bloquant ni majeur.

| Critère | Résultat | Test |
|---|---|---|
| Scénario : tests de composants | ✅ | `frontend/src/App.test.tsx` (2 tests) via `make test-front` |
| Scénario : test de bout en bout | ✅ | `frontend/e2e/home.spec.ts` via `make e2e` (Chromium) |
| Scénario : échec détecté | ✅ | tests temporaires volontairement faux (retirés) |
| Scénario : qualité | ✅ | `npm run lint`, `npm run build` |

## Preuves

### Tests de composants
```
$ make test-front
docker compose exec frontend npx vitest run
 RUN  v5.1.2 /app
 ✓ src/App.test.tsx (2 tests) 255ms
 Test Files  1 passed (1)
      Tests  2 passed (2)
EXIT=0
```

### Test de bout en bout
```
$ make e2e
docker compose run --rm playwright npx playwright test
Running 1 test using 1 worker
  ✓  1 [chromium] › e2e/home.spec.ts:4:1 › la page d’accueil du front s’affiche (345ms)
  1 passed (1.1s)
EXIT=0
```

### Échec détecté
Tests temporaires ajoutés puis supprimés : `src/QaTemp.test.tsx` (texte attendu absent) et
`e2e/qa-temp.spec.ts` (titre attendu absent).
```
$ make test-front
 Test Files  1 failed | 1 passed (2)
      Tests  1 failed | 2 passed (3)
make: *** [Makefile:58: test-front] Error 1        -> code 2

$ make e2e
  2 failed
    [chromium] › e2e/qa-temp.spec.ts:2:1 › qa faux e2e
    ...
  1 passed (3.3s)
make: *** [Makefile:61: e2e] Error 1               -> code 2
```

### Qualité
```
$ docker compose exec frontend npm run lint
Found 0 warnings and 0 errors.
Finished in 12ms on 9 files with 116 rules using 4 threads.   -> code 0

$ docker compose exec frontend npm run build
> tsc -b && vite build
vite v8.4.6 building client environment for production...
✓ built in 193ms                                              -> code 0
```

### Vérifications supplémentaires
- **Le build couvre les fichiers de test** : une erreur de type volontaire dans `src/qa-type.test.ts`
  et `e2e/qa-type.spec.ts` (fichiers retirés ensuite) fait échouer `tsc -b` (TS2322 dans les deux
  fichiers) et `npm run build` (code 1).
- **Relais vers l'API depuis le navigateur Playwright** : un `fetch('http://localhost:8080/api')`
  exécuté dans la page renvoie 401 (même réponse que `curl` depuis l'hôte, `/api` exige un jeton) :
  le navigateur atteint bien l'API par le relais et la réponse CORS (`Access-Control-Allow-Origin:
  http://localhost:5173`) est lisible. Les futurs tests e2e pourront appeler l'API.
- **Dépendances** : `npm ls` sans erreur ; `@playwright/test@1.66.1` identique au tag de l'image
  `mcr.microsoft.com/playwright:v1.66.1-noble` ; `vite@8.4.6`, `vitest@5.1.2`. `npm audit` non
  relancé (certificat du registre refusé dans cette session).
- **Git** : `test-results/` et `playwright-report/` créés par `make e2e` sont bien ignorés.
- **Profil `e2e`** : le service `playwright` n'apparaît pas dans `docker compose ps` (non démarré par `make up`).
- **Écart accepté** : `docker compose exec frontend npx playwright test` (commande de la règle métier)
  échoue (code 1), comme attendu sous Alpine ; `make e2e` passe par le service `playwright`.

## Bugs

### BUG-1 — La règle métier de la story cite encore la commande e2e abandonnée (mineur, documentation)
Étapes : lire la section « Règles métier » de la story, lancer
`docker compose exec frontend npx playwright test`.
Attendu : la commande documentée fonctionne, ou la règle reflète l'écart accepté.
Obtenu : la commande échoue (Chromium indisponible dans l'image Alpine) ; seules les notes de
réalisation et `CLAUDE.md` décrivent `make e2e` / le service `playwright`.
Correction proposée : le PO met à jour la règle métier (`make e2e`, service `playwright`).

## Points à clarifier avec le PO
- Valider la nouvelle formulation de la règle métier e2e (voir BUG-1).
