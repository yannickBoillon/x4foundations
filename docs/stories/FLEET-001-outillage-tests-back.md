# FLEET-001 — Outillage de tests back et recette de l'API Races

Statut : terminée
Priorité : haute
Périmètre : back

## Contexte
PHPUnit, ApiTestCase et Foundry ne sont pas installés (voir `CLAUDE.md`) : la recette se fait
aujourd'hui à la main avec `curl`. Toutes les stories suivantes demandent des tests
fonctionnels de l'API. L'API Races existe déjà mais n'a jamais été recettée : elle sert de
premier cas de test et de modèle pour les autres ressources.

## Récit
En tant que QA, je veux pouvoir lancer une suite de tests automatisés de l'API dans Docker
afin de vérifier chaque critère d'acceptation sans manipulation manuelle et d'éviter les
régressions.

## Règles métier
- Les tests tournent dans le conteneur `php` avec `docker compose exec php bin/phpunit`.
- Les tests utilisent une base de données dédiée, distincte de la base de développement : lancer
  les tests ne modifie ni ne supprime aucune donnée de la base de développement.
- Chaque test part d'une base dans un état connu (aucune donnée laissée par un autre test).
- Des fabriques de données de test existent pour `User` (avec un ou plusieurs rôles) et `Race`.
- Une cible `make test` lance la suite complète.

## Permissions
Aucune nouvelle permission. Rappel de l'existant testé :
- `ROLE_PERMISSION_RACE_READ` → `ROLE_USER`
- `ROLE_PERMISSION_RACE_WRITE` → `ROLE_ADMIN`

## Critères d'acceptation
Scénario : la suite de tests se lance
  Étant donné la stack Docker démarrée
  Quand je lance `make test`
  Alors PHPUnit s'exécute dans le conteneur `php` et se termine avec le code de sortie 0

Scénario : isolation de la base de développement
  Étant donné une race `argon` présente dans la base de développement
  Quand je lance `make test`
  Alors la race `argon` est toujours présente dans la base de développement

Scénario : tests de l'API Races (doivent exister et passer)
  Les cas suivants sont couverts par des tests fonctionnels dans `tests/Catalog/Functional/` :
  | Requête                                   | Utilisateur        | Attendu |
  |-------------------------------------------|--------------------|---------|
  | GET /api/races                            | anonyme            | 401     |
  | GET /api/races                            | ROLE_USER          | 200, races triées par code croissant |
  | GET /api/races/{id}                       | ROLE_USER          | 200, champs `id`, `code`, `name` uniquement |
  | GET /api/races/{id inconnu}               | ROLE_USER          | 404     |
  | POST /api/races {"code":"argon","name":"Argon"} | ROLE_USER    | 403     |
  | POST /api/races {"code":"argon","name":"Argon"} | ROLE_ADMIN   | 201     |
  | POST /api/races avec un code déjà utilisé | ROLE_ADMIN         | 409     |
  | POST /api/races {"code":"Argon Fed","name":"x"} | ROLE_ADMIN   | 422, violation sur `code` |
  | POST /api/races {"code":"argon","name":""} | ROLE_ADMIN        | 422, violation sur `name` |
  | POST /api/races avec un nom de 121 caractères | ROLE_ADMIN     | 422, violation sur `name` |
  | PATCH /api/races/{id} {"name":"Argoniens"} | ROLE_ADMIN        | 200, `name` = "Argoniens", `code` inchangé |
  | PATCH /api/races/{id} {"name":"x"}         | ROLE_USER         | 403     |
  | DELETE /api/races/{id}                    | ROLE_ADMIN         | 204, puis GET → 404 |
  | DELETE /api/races/{id}                    | ROLE_USER          | 403     |
  | DELETE /api/races/{id inconnu}            | ROLE_ADMIN         | 404     |

Scénario : contrôles qualité
  Quand je lance `make qa`
  Alors PHPStan (niveau max) et la vérification du style passent, code de test compris

## Contrat d'API
Aucun endpoint nouveau ni modifié. Comportement constaté de l'existant (couvert par
`tests/Catalog/Functional/RaceApiTest.php`), conforme au tableau ci-dessus :

| Méthode + URL | Permission | Succès | Erreurs |
|---|---|---|---|
| `GET /api/races` | `ROLE_PERMISSION_RACE_READ` | 200, collection JSON-LD (`member`, `totalItems`), triée par `code` croissant, paginée | 401 |
| `GET /api/races/{id}` | `ROLE_PERMISSION_RACE_READ` | 200, `{"id", "code", "name"}` (+ `@context`, `@id`, `@type` en JSON-LD) | 401, 404 |
| `POST /api/races` | `ROLE_PERMISSION_RACE_WRITE` | 201, la race créée | 401, 403, 409 (code déjà utilisé), 422 (`violations[].propertyPath`) |
| `PATCH /api/races/{id}` (`Content-Type: application/merge-patch+json`, `{"name": "..."}`) | `ROLE_PERMISSION_RACE_WRITE` | 200, la race renommée, `code` inchangé | 401, 403, 404, 422 |
| `DELETE /api/races/{id}` | `ROLE_PERMISSION_RACE_WRITE` | 204 | 401, 403, 404 |

## Notes techniques (dev-back)
Lancer les tests :
```bash
make test                                   # suite complète
make test c="tests/Catalog"                 # un dossier ou un fichier
docker compose exec php bin/phpunit --filter testAdminCreatesRace
```

Outillage installé (`require-dev`) : `phpunit/phpunit` 13, `symfony/phpunit-bridge`,
`symfony/browser-kit`, `symfony/css-selector`, `api-platform/test` (ApiTestCase non déprécié
`ApiPlatform\Test\ApiTestCase`), `zenstruck/foundry` 2, `phpstan/phpstan-phpunit`.

- **Base de test** : `fleet_api_test`, dans le même serveur PostgreSQL (`DATABASE_URL` suffixé
  `_test` par `doctrine.yaml`, `when@test`). Foundry la crée si besoin et la remet à zéro par les
  **migrations** (`zenstruck_foundry.yaml`, `mode: migrate`) ; chaque test part d'une base vide
  (attribut `#[ResetDatabase]`).
- **Protection de la base de dev** : le conteneur `php` exporte `APP_ENV=dev`. `phpunit.dist.xml`
  force `APP_ENV=test` dans `$_SERVER` **et** `$_ENV`, et `tests/bootstrap.php` arrête la suite si
  l'environnement n'est pas `test`.
- **JWT en test** : signature HMAC avec un secret fixe (`JWT_TEST_SECRET` dans `.env.test`,
  `lexik_jwt_authentication.yaml`, `when@test`) : aucune clé `config/jwt/*.pem` n'est nécessaire.
- **Messenger en test** : transport `async` en mémoire (`in-memory://`), rien n'est envoyé à RabbitMQ.
- **Logs en test** : `var/log/test.log` (pas de Monolog ; sinon les 401/403/404 attendus
  s'affichent dans la sortie de PHPUnit).
- **Écrire un test fonctionnel** : étendre `App\Tests\Api\ApiTestCase` (attribut Foundry
  `#[ResetDatabase]` inclus ; les fabriques sont démarrées par l'extension PHPUnit de Foundry), puis `self::anonymousClient()`, `self::clientWithRoles(Role::Admin)` ou
  `self::clientFor($user)` (vrai jeton JWT dans `Authorization: Bearer`).
- **Fabriques** : `tests/<Module>/Factory/`, déclarées en services en test (injection possible).
  `RaceFactory::createOne(['code' => 'argon', 'name' => 'Argon'])`,
  `UserFactory::new()->withRoles(Role::Admin)->create()` (mot de passe par défaut
  `UserFactory::DEFAULT_PASSWORD`, haché par le hasher de l'application : connexion possible par
  `POST /api/auth`).

Points pour le PO :
- « champs `id`, `code`, `name` uniquement » : en JSON-LD (format par défaut) la réponse contient
  aussi les métadonnées `@context`, `@id`, `@type`. Le test vérifie qu'il n'y a aucun autre champ
  métier, et qu'en `Accept: application/json` la réponse est exactement `{id, code, name}`.
- Aucun écart constaté avec le tableau : aucune modification de l'API Races.

## Suites de revue
Remarques du reviewer (aucun Bloquant) et BUG-1 de la recette (`docs/qa/FLEET-001.md`), traitées par dev-back :

- **BUG-1, protection de la base de dev (défense en profondeur)** :
  - Foundry n'est chargé qu'en `test` (`config/bundles.php`, `zenstruck_foundry.yaml` sous `when@test` seulement) :
    en `dev`, aucune remise à zéro de base n'est possible.
  - `tests/Api/ApiTestCase.php` : traits `Factories`/`ResetDatabase` (dépréciés avec l'extension) remplacés par
    l'attribut `#[Zenstruck\Foundry\Attribute\ResetDatabase]`. Garde-fou dans `createKernel()` (environnement
    `test` obligatoire) et `bootKernel()` (base dont le nom finit par `_test` + `TEST_TOKEN`). Foundry démarre le
    kernel par `bootKernel()` avant toute remise à zéro : le garde-fou passe en premier.
  - Vérifié sur une base jetable `fleet_api_scratch` (copie de `fleet_api`, supprimée ensuite) avec le
    contournement de QA (`--no-configuration`, `KERNEL_CLASS`, `DEFAULT_URI`), avec et sans l'extension Foundry :
    `LogicException ... environnement "test" (reçu : "dev")`, base jetable intacte (1 race `argon`, 5 utilisateurs).
    `fleet_api` : 1 race, 5 utilisateurs avant et après.
- `phpunit.dist.xml` : `ignoreIndirectDeprecations="true"` **conservé** (voir le commentaire dans le fichier) :
  sans lui, `failOnDeprecation` casse la suite sur des dépréciations tierces (DoctrineBundle `ConnectionFactory`
  → `Type::hasType/addType/overrideType` de DBAL, type DBAL `datetime` d'une dépendance). Les deux dépréciations
  de notre côté ont été corrigées : `User::eraseCredentials()` marquée `#[\Deprecated]` (Symfony 7.3),
  option Foundry `enable_auto_refresh_with_lazy_objects: true` (valeur de Foundry 3).
- `composer.json` : `"php": ">=8.4"` (hash de `composer.lock` mis à jour, `composer validate` OK).
- Exécutions en parallèle : `make test t=_qa` → `TEST_TOKEN=_qa`, base `fleet_api_test_qa` (doctrine.yaml :
  `dbname_suffix: '_test%env(default::TEST_TOKEN)%'`).
- Messenger en test : transport `failed` aussi en `in-memory://`. Logger de test au niveau `warning`.
- `RaceApiTest::testAdminRenamesRace` : assertion redondante retirée. `/bin/.phpunit.result.cache` retiré du
  `.gitignore` (fichier supprimé). Docblock « un client par test » dans `ApiTestCase`.

## Hors périmètre
- Outillage de tests front (FLEET-002).
- Intégration continue (pipeline CI).
- Toute modification du comportement de l'API Races : si un test révèle un écart avec le
  tableau ci-dessus, le signaler au PO avant de corriger.
