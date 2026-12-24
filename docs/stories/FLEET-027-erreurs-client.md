# FLEET-027 — Erreurs client : jamais de 500, 400 ou 422 selon le cas

Statut : prête
Priorité : moyenne
Périmètre : back

## Contexte
Les recettes FLEET-001 et FLEET-003 (`docs/qa/FLEET-001.md`, `docs/qa/FLEET-003.md`) ont relevé
des réponses d'erreur non couvertes par les stories :
- BUG-2 : un nom fait uniquement d'espaces renvoie 400 sans `violations` au lieu de 422 ;
- BUG-3 : un JSON invalide ou un champ mal typé (`"name": 42`) renvoie 500 ;
- BUG-4 : un POST en `application/json` qui contient un champ `id` renvoie 500.

Ces comportements viennent de la configuration commune de l'API. Ils concernent donc toutes les
ressources, y compris celles qui restent à construire. Cette story fixe la règle transverse
(reprise dans `docs/SPEC.md` §9) et l'applique aux ressources existantes : races, utilisateurs
(inscription, affectation et retrait de rôle), profil, authentification. Les stories d'écriture
suivantes (007 et suivantes, 025, 026) appliqueront cette règle sans la redéfinir.

## Récit
En tant que client de l'API (l'écran d'administration en premier), je veux recevoir une erreur
client explicite et rattachée au bon champ quand j'envoie une requête incorrecte, afin d'afficher
un message utile à l'utilisateur au lieu d'une « erreur serveur ».

## Règles métier
1. **Jamais de 500 sur une entrée client.** Une requête mal formée, mal typée ou invalide reçoit
   toujours une réponse 4xx. Un 500 ne signale qu'une panne côté serveur.
2. **400 : requête mal formée**, c'est-à-dire un corps qu'on ne peut pas lire comme un objet JSON :
   JSON syntaxiquement invalide, ou corps vide sur une opération qui en attend un. Le corps de la
   réponse est une erreur JSON avec un champ `detail` non vide.
3. **422 avec `violations` : donnée lisible mais invalide.** Cela couvre le champ absent, `null`,
   vide, fait uniquement d'espaces, trop long, au mauvais format, d'un mauvais type JSON (nombre
   au lieu de texte, par exemple), ou une valeur hors de la liste autorisée. Chaque violation
   indique le champ dans `violations[].propertyPath` et un `message` non vide. Une erreur de
   saisie sur un champ ne renvoie **jamais** 400.
4. **Règle métier non rattachée à un champ** (ex. retrait de son propre `ROLE_ADMIN`, SPEC §4) :
   422 avec le message dans `detail`. Les cas déjà définis restent inchangés : 409 pour un code
   déjà utilisé ou un élément référencé, 404 pour un identifiant inconnu ou mal formé.
5. **Champs inconnus ou en lecture seule : ignorés sans erreur.** Un champ que l'opération
   n'accepte pas (champ inconnu, `id`, `code` en modification) est ignoré, quel que soit le
   format (`application/json`, `application/ld+json`, `application/merge-patch+json`). La
   requête est traitée comme s'il était absent. L'identifiant est toujours celui généré par le
   serveur (en création) ou celui de l'URL (en modification). Le `code` reste inchangé.
6. **Normalisation avant validation.** Les espaces de début et de fin d'un nom sont retirés
   **avant** les contrôles d'obligation et de longueur. Un nom fait uniquement d'espaces est donc
   traité comme un nom vide (même violation, même message). Un nom de 118 caractères suivi de
   3 espaces est accepté et enregistré avec 118 caractères. Les codes ne sont pas normalisés :
   un code avec un espace est refusé (422 sur `code`) par la règle de format existante.
7. **Comportements standard de Symfony, API Platform et Lexik, acceptés tels quels** (pas de
   correction) :
   - type de contenu non pris en charge (ex. PATCH en `application/json` au lieu de
     `application/merge-patch+json`) → 415 ; format demandé non pris en charge (`Accept`) → 406 ;
   - méthode non prévue sur une route existante → 405, **même sans jeton**, car le routage passe
     avant l'authentification (ex. `POST /api/me` anonyme → 405, pas 401). En revanche, une
     requête anonyme sur une route existante avec un identifiant inconnu renvoie 401, pas 404 ;
   - `HEAD` sur une route `GET` → même code que le `GET`, sans corps (ex. `HEAD /api/me` → 200) ;
   - `OPTIONS` → 405, même si l'en-tête `Allow` annonce `OPTIONS` ;
   - **401 : le front ne se fie qu'au code, jamais au message.** Les messages possibles sont
     `JWT Token not found`, `Invalid JWT Token`, `Expired JWT Token`, et `Invalid credentials.`
     pour le jeton d'un compte supprimé. Tout 401 vaut fin de session : le front déconnecte
     l'utilisateur, comme le prévoit déjà FLEET-004.
8. **Tests `known-bug` réactivés.** Les tests marqués `#[Group('known-bug')]` dans
   `tests/Catalog/Functional/RaceApiEdgeCasesTest.php` (BUG-2, BUG-3, BUG-4) perdent ce groupe et
   rejoignent la suite par défaut. L'exclusion du groupe `known-bug` est retirée de
   `phpunit.dist.xml` s'il n'en reste plus aucun. Le cas « nom de type entier » du test
   `testMalformedBodyReturnsClientError` est resserré sur 422 avec une violation sur `name`
   (règle 3), au lieu de « 400 ou 422 ».

## Permissions
Aucune nouvelle permission. Les contrôles d'accès existants passent avant la validation du corps :
une requête sans la permission reçoit 401 ou 403, même avec un corps invalide.

## Critères d'acceptation
Sauf mention contraire, les requêtes sont envoyées par un `ROLE_ADMIN` (seul rôle qui a
aujourd'hui `ROLE_PERMISSION_RACE_WRITE`), avec la race `argon` « Argon » déjà en base. Pour
chaque cas en erreur, aucune donnée n'est créée ni modifiée.

Scénario : requête mal formée → 400
  | Requête                                                              | Attendu |
  |----------------------------------------------------------------------|---------|
  | POST /api/races, `application/ld+json`, corps `{"code":`             | 400, `detail` non vide |
  | POST /api/races, `application/json`, corps `{"code":`                | 400, `detail` non vide |
  | PATCH /api/races/{id argon}, `application/merge-patch+json`, corps `{"name":` | 400, `detail` non vide |
  | POST /api/races, `application/ld+json`, corps vide                   | 400 |
  | POST /api/users (inscription, anonyme), corps `{"email":`            | 400 |
  | POST /api/users/{id}/roles, corps `{"role":`                         | 400 |
  | POST /api/auth, corps `{"email":`                                    | 400 |

Scénario : donnée mal typée ou nulle → 422 sur le champ
  | Requête                                                     | Attendu |
  |-------------------------------------------------------------|---------|
  | POST /api/races `{"code":"teladi","name":42}`               | 422, violation sur `name` |
  | POST /api/races `{"code":42,"name":"Teladi"}`               | 422, violation sur `code` |
  | POST /api/races `{"code":"teladi","name":null}`             | 422, violation sur `name` |
  | POST /api/races `{"code":"teladi","name":["Teladi"]}`       | 422, violation sur `name` |
  | PATCH /api/races/{id argon} `{"name":42}`                   | 422, violation sur `name` ; nom toujours « Argon » |
  | POST /api/users/{id}/roles `{"role":42}`                    | 422, violation sur `role` |
  | POST /api/users (inscription) `{"email":42,"plainPassword":"password123"}` | 422, violation sur `email` |

Scénario : nom fait uniquement d'espaces → 422 (BUG-2)
  Quand j'envoie `POST /api/races {"code":"teladi","name":"   "}`
  Alors la réponse est 422 avec une violation sur `name`
  Et le message est le même que pour `{"code":"teladi","name":""}`
  Et la même règle vaut pour `PATCH /api/races/{id argon} {"name":"   "}` (nom toujours « Argon »)

Scénario : longueur contrôlée après retrait des espaces de bord
  Quand j'envoie `POST /api/races` avec le code `teladi` et un nom de 118 « a » suivi de 3 espaces
  Alors la réponse est 201 et `name` vaut les 118 « a », sans espace
  Et avec un nom de 121 « a » sans espace, la réponse est 422 avec une violation sur `name`

Scénario : `id` envoyé en création, quel que soit le format (BUG-4)
  Quand j'envoie `POST /api/races {"id":"<UUID v7 au hasard>","code":"teladi","name":"Teladi"}`
  avec `Content-Type: application/json`
  Alors la réponse est 201
  Et l'`id` renvoyé est différent de celui envoyé
  Et le même comportement est obtenu avec `Content-Type: application/ld+json`

Scénario : `id` envoyé en modification
  Quand j'envoie `PATCH /api/races/{id argon} {"id":"<autre UUID v7>","name":"Argoniens"}`
  Alors la réponse est 200, `id` vaut l'identifiant de `argon` et `name` vaut « Argoniens »
  Et aucune autre race n'est créée ni modifiée

Scénario : champs inconnus ou en lecture seule ignorés
  | Requête                                                        | Attendu |
  |----------------------------------------------------------------|---------|
  | POST /api/races `{"code":"teladi","name":"Teladi","color":"red"}` | 201, la réponse ne contient pas `color` |
  | PATCH /api/races/{id argon} `{"code":"teladi","name":"Argoniens"}` | 200, `code` = `argon`, `name` = « Argoniens » |

Scénario : droits d'accès avant validation du corps
  | Requête                                            | Utilisateur | Attendu |
  |----------------------------------------------------|-------------|---------|
  | POST /api/races, corps `{"code":`                  | anonyme     | 401     |
  | POST /api/races, corps `{"code":`                  | ROLE_USER   | 403     |
  | POST /api/races `{"code":"teladi","name":42}`      | ROLE_USER   | 403     |

Scénario : comportements standard acceptés
  | Requête                                                              | Utilisateur | Attendu |
  |----------------------------------------------------------------------|-------------|---------|
  | PATCH /api/races/{id argon} en `Content-Type: application/json`       | ROLE_ADMIN  | 415     |
  | GET /api/races avec `Accept: application/xml`                         | ROLE_USER   | 406     |
  | POST /api/me                                                          | anonyme     | 405     |
  | HEAD /api/me                                                          | ROLE_USER   | 200, sans corps |
  | OPTIONS /api/me                                                       | ROLE_USER   | 405     |
  | GET /api/me avec le jeton d'un compte supprimé depuis                 | —           | 401     |

Scénario : aucun 500 sur la suite de tests
  Quand la suite complète est lancée (`make test`), groupe `known-bug` compris
  Alors elle est verte
  Et plus aucun test ne porte `#[Group('known-bug')]` pour BUG-2, BUG-3 ou BUG-4

## Contrat d'API
(rempli par dev-back : format exact des corps d'erreur 400 et 422, en JSON et en JSON-LD)

## Hors périmètre
- Rejeter les champs inconnus ou en lecture seule (décision : ils sont ignorés, règle 5).
- Modifier les comportements standard listés en règle 7 (405 avant 401, `HEAD`, `OPTIONS`,
  messages 401 de Lexik).
- Messages d'erreur personnalisés ou traduits pour 400, 405, 406 et 415.
- Écrans : l'affichage des erreurs 422 sous les champs est déjà prévu par FLEET-005 et FLEET-006.
- BUG-1 (garde-fou de la base de dev dans les tests) : outillage de tests, à traiter à part.
- CORS et requêtes de pré-vérification (`OPTIONS`) : à traiter si le front est un jour servi
  depuis une autre origine que l'API.
