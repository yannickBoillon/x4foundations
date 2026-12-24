# Recette FLEET-001 — validée

Recette du 2026-12-24. Story : `docs/stories/FLEET-001-outillage-tests-back.md`.
Les 4 critères d'acceptation sont validés (4/4), et les 15 lignes du tableau Races sont couvertes et vertes.
Les bugs listés plus bas portent sur la robustesse du garde-fou (BUG-1) et sur des
comportements de l'API Races hors du tableau de la story (BUG-2 à BUG-4). La story interdit de
modifier l'API Races sans passer par le PO : ces bugs ne bloquent donc pas la story, ils sont à arbitrer par le PO.

| Critère | Résultat | Test / preuve |
|---|---|---|
| La suite se lance (`make test`, code de sortie 0) | ✅ | `make test` → `OK (58 tests, 155 assertions)`, exit 0 (23 tests FLEET-001 du dev + 20 tests QA + 15 tests `tests/User/` de FLEET-003, en cours chez dev-back). 15 exécutions consécutives de `bin/phpunit` : 15 vertes |
| Un test volontairement faux fait échouer la suite | ✅ | `tests/Qa/QaTempFailingTest.php` (`assertSame(1, 2)`) → `FAILURES! Tests: 24, Failures: 1`, `make: *** [Makefile:55: test] Error 1`, exit 2. Test retiré ensuite |
| Isolation de la base de dev (race `argon` toujours présente) | ✅ | Instantané de `fleet_api` avant et après chaque `make test` : `races=1, users=5, codes=argon`, empreintes md5 des tables `race` et `users` identiques (`diff` vide). Les tests écrivent dans `fleet_api_test`. Voir aussi BUG-1 |
| Chaque test part d'une base connue | ✅ | `RaceApiTest::testListIsSortedByCode` (`totalItems` = 3 exactement), `RaceFactory::assert()->empty()` / `count(1)` dans les tests d'écriture, trait `ResetDatabase` |
| Fabriques `User` (un ou plusieurs rôles) et `Race` | ✅ | `tests/User/Factory/UserFactory.php` (`withRoles(Role ...$roles)`), `tests/Catalog/Factory/RaceFactory.php` ; utilisées par toute la suite |
| GET /api/races, anonyme → 401 | ✅ | `tests/Catalog/Functional/RaceApiTest.php::testListRequiresAuthentication` ; curl → 401 `JWT Token not found` |
| GET /api/races, ROLE_USER → 200, tri par code | ✅ | `RaceApiTest::testListIsSortedByCode` ; curl (pilote) → 200, `member` + `totalItems` |
| GET /api/races/{id}, ROLE_USER → 200, `id`, `code`, `name` uniquement | ✅ | `RaceApiTest::testGetExposesOnlyIdCodeAndName` ; curl `Accept: application/json` → `{"id":"94c6…","code":"argon","name":"Argon"}` |
| GET /api/races/{id inconnu} → 404 | ✅ | `RaceApiTest::testGetUnknownRaceReturns404` ; curl → 404 |
| POST, ROLE_USER → 403 | ✅ | `RaceApiTest::testUserCannotCreateRace` ; curl → 403 `doesn't have ROLE_PERMISSION_RACE_WRITE` |
| POST, ROLE_ADMIN → 201 | ✅ | `RaceApiTest::testAdminCreatesRace` ; curl (race temporaire `qa_tmp`, supprimée ensuite) → 201 |
| POST, code déjà utilisé → 409 | ✅ | `RaceApiTest::testCreateWithUsedCodeReturns409` ; curl `argon` → 409 |
| POST `{"code":"Argon Fed"}` → 422 sur `code` | ✅ | `RaceApiTest::testCreateWithInvalidPayloadReturns422` (code au mauvais format) ; curl → 422 `propertyPath: code` |
| POST `{"name":""}` → 422 sur `name` | ✅ | idem (nom vide) ; curl → 422 `propertyPath: name` |
| POST, nom de 121 caractères → 422 sur `name` | ✅ | idem (nom de 121 caractères) ; curl → 422 `propertyPath: name` |
| PATCH `{"name":"Argoniens"}`, ROLE_ADMIN → 200, `code` inchangé | ✅ | `RaceApiTest::testAdminRenamesRace` ; curl → 200, `code` `qa_tmp` inchangé |
| PATCH, ROLE_USER → 403 | ✅ | `RaceApiTest::testUserCannotRenameRace` ; curl → 403 |
| DELETE, ROLE_ADMIN → 204 puis GET → 404 | ✅ | `RaceApiTest::testAdminDeletesRace` ; curl → 204 puis 404 |
| DELETE, ROLE_USER → 403 | ✅ | `RaceApiTest::testUserCannotDeleteRace` ; curl → 403 |
| DELETE {id inconnu}, ROLE_ADMIN → 404 | ✅ | `RaceApiTest::testDeleteUnknownRaceReturns404` ; curl → 404 |
| Contrôles qualité (`make qa`, code de test compris) | ✅ | PHPStan `level: max`, `tests/` ajouté aux `paths` → `[OK] No errors` ; PHP-CS-Fixer (Finder sur tout le projet) → `Found 0 of 42 files that can be fixed` |

Requêtes curl utilisées (API de dev, jeton obtenu par `POST /api/auth`, comptes
`admin@fleet.test` / `pilote@fleet.test`, mot de passe `password123`) :
```bash
curl -s -X POST http://localhost:8080/api/auth -H 'Content-Type: application/json' \
  -d '{"email":"admin@fleet.test","password":"password123"}' | jq -r .token
curl -H "Authorization: Bearer $TOKEN" [-H 'Content-Type: application/ld+json' -X POST -d '{…}'] http://localhost:8080/api/races[/{id}]
```
Le comportement de l'API de dev correspond aux tests pour les 15 lignes du tableau. Les écritures
ont porté sur des races temporaires (`qa_tmp`, `qa_tmp2`), supprimées ensuite : la base de dev est
revenue à son état initial (vérifié par md5).

### Tests ajoutés par QA
`tests/Catalog/Functional/RaceApiEdgeCasesTest.php` :
- 20 cas verts : 401 en anonyme sur l'item et sur POST/PATCH/DELETE ; jeton invalide → 401 ;
  `ROLE_PILOT` et `ROLE_FLEET_COMMANDER` → 403 en création ; `code` envoyé en PATCH ignoré ;
  `id` envoyé en POST JSON-LD ignoré ; PATCH sur un id inconnu → 404 ; id mal formé → 404 ;
  nom de 120 caractères multi-octets accepté ; code de 64 caractères accepté ; 422 sur code absent,
  en majuscules, avec tiret, de 65 caractères, avec caractères spéciaux, et sur nom absent ;
  PATCH avec nom vide, sans nom, de 121 caractères → 422.
- 5 cas du groupe `known-bug` (BUG-2 à BUG-4) : ils échouent volontairement.
- `phpunit.dist.xml` : groupe `known-bug` exclu de la suite par défaut. Pour le lancer :
  `docker compose exec php bin/phpunit --group known-bug`, qui donne aujourd'hui 5 échecs.

### Garde-fou APP_ENV, vérifié en profondeur
Tous les essais ont été faits sur une base jetable `fleet_api_qa_scratch` (`DATABASE_URL`
surchargé), jamais sur `fleet_api`. La base a été supprimée après les essais.

| Essai | Résultat |
|---|---|
| `make test` / `bin/phpunit` (le conteneur exporte `APP_ENV=dev`) | Les tests tournent en `test` sur `*_test` ✅ |
| `docker compose exec -e APP_ENV=dev php bin/phpunit` | `force="true"` l'emporte : les tests tournent en `test` sur `fleet_api_qa_scratch_test`, la base visée reste intacte ✅ |
| `bin/phpunit --no-configuration` | Échec immédiat (`KERNEL_CLASS` manquant), rien n'est touché ✅ |
| `bin/phpunit --no-configuration` + `KERNEL_CLASS` | Foundry lance `doctrine:database:drop --force` **en env dev**, qui échoue seulement faute de `DEFAULT_URI` ⚠️ |
| `bin/phpunit --no-configuration` + `KERNEL_CLASS` + `DEFAULT_URI` | **La base visée par `DATABASE_URL` est supprimée puis recréée** : la race `argon` de la base jetable a disparu ❌ → BUG-1 |

## Bugs

### BUG-1 — Le garde-fou de la base de dev est contournable hors de phpunit.dist.xml (mineur)
- Étapes : `docker compose exec -e KERNEL_CLASS='App\Kernel' -e DEFAULT_URI=http://localhost php bin/phpunit --no-configuration tests/Catalog/Functional`
  (essai fait avec `-e DATABASE_URL=…/fleet_api_qa_scratch`).
- Attendu : la suite refuse de tourner hors de l'environnement `test`, ou ne touche jamais une base qui ne finit pas par `_test`.
- Obtenu : `tests/bootstrap.php` n'est pas chargé, le kernel démarre en `dev` (`APP_ENV=dev` du conteneur), et le trait
  `ResetDatabase` de Foundry supprime puis recrée la base de dev. Foundry est actif en dev
  (`config/bundles.php` : `'dev' => true`, `zenstruck_foundry.yaml` : `when@dev` avec `reset.mode: migrate`).
- Gravité mineure : il faut contourner volontairement la configuration officielle (3 manipulations).
  L'impact, lui, serait la perte complète de la base de dev, ce qui est déjà arrivé une fois.
- Pistes pour dev-back, en défense en profondeur :
  1. activer Foundry en `test` uniquement (`bundles.php`) ;
  2. vérifier dans `ApiTestCase` (ou dans un `KernelTestCase` de base) que la base connectée finit par `_test`, avant toute remise à zéro.
- Pas de test automatisé : reproduire ce cas dans la suite demanderait de lancer PHPUnit hors configuration. Reproduction manuelle décrite ci-dessus.

### BUG-2 — Nom composé uniquement d'espaces : 400 sans violation au lieu de 422 (mineur)
- Étapes : en ROLE_ADMIN, `POST /api/races {"code":"qa_tmp4","name":"   "}`, ou `PATCH /api/races/{id} {"name":"   "}`.
- Attendu : 422 avec une violation sur `name`, comme un nom vide (contrat d'API : erreurs de validation en 422 via `violations[].propertyPath`).
- Obtenu : 400 `"Le nom ne peut pas être vide."` sans `violations`. Le `NotBlank` du DTO accepte les espaces ;
  l'entité (`CatalogCode::normalizeName`) lève alors une `InvalidArgumentException`, convertie en 400.
- Effet pour le front : le formulaire ne pourra pas rattacher l'erreur au champ `name`.
- Test : `RaceApiEdgeCasesTest::testWhitespaceOnlyNameReturns422` (POST et PATCH, groupe `known-bug`).

### BUG-3 — Corps JSON mal formé ou mal typé : 500 au lieu d'une erreur client (mineur)
- Étapes : en ROLE_ADMIN, `POST /api/races` avec le corps `{"code":` (JSON invalide) ou `{"code":"argon","name":42}`.
- Attendu : 400 (ou 422).
- Obtenu : 500 `"Syntax error"`, ou 500 `"The input data is misformatted."`.
- Test : `RaceApiEdgeCasesTest::testMalformedBodyReturnsClientError` (2 cas, groupe `known-bug`).

### BUG-4 — POST en application/json avec un champ `id` : 500 (mineur)
- Étapes : en ROLE_ADMIN, `POST /api/races` avec `Content-Type: application/json` et le corps `{"id":"0190b2a4-…","code":"qa_tmp9","name":"QA"}`.
- Attendu : `id` ignoré (201, comme en JSON-LD) ou erreur client.
- Obtenu : 500 `"Update is not allowed for this operation."`. Rien n'est créé. En `application/ld+json`, le même corps donne 201 et l'`id` est ignoré.
- Test : `RaceApiEdgeCasesTest::testPostWithIdInPlainJsonIsNotAServerError` (groupe `known-bug`).
  Le cas JSON-LD est couvert par `testPostIgnoresClientProvidedIdInJsonLd`, qui est vert.

## composer audit
Le dev avait relevé 15 alertes. D'après le lead, elles ont été corrigées pendant la recette, à la demande de l'utilisateur :
guzzlehttp/guzzle 7.16.0 → 7.19.1, guzzlehttp/promises 2.6.0 → 2.6.2, guzzlehttp/psr7 2.13.2 → 2.13.8,
lcobucci/jwt 5.6.1 → 5.7.0.

Vérification QA : `composer audit --locked` → `No security vulnerability advisories found.`
`composer show --locked` confirme guzzle 7.19.1 et lcobucci/jwt 5.7.0. La suite (`make test`) et `make qa`
ont été relancées après ces mises à jour : elles sont vertes.

## Points à clarifier avec le PO
1. **`code` envoyé en PATCH** : il est aujourd'hui ignoré sans erreur (200, code inchangé). Faut-il plutôt le rejeter (400/422) pour que le client sache que le champ est immuable ?
2. **Erreurs de validation métier** (BUG-2) : confirmer que toute erreur de saisie doit renvoyer 422 avec `violations` et jamais 400. C'est la règle qui servira de modèle aux autres ressources.
3. **Erreurs 500 sur entrée invalide** (BUG-3, BUG-4) : à corriger dans une story technique transverse ? Le comportement vient de la configuration API Platform et concernera toutes les ressources.
4. **Longueur du nom** : `Length(max: 120)` s'applique avant le `trim` de l'entité. Un nom de 118 caractères suivi de 3 espaces est donc refusé alors qu'il en ferait 118 une fois normalisé. C'est sans gravité, mais à trancher.
