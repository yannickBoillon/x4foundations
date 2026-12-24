# Recette FLEET-003 — validée

Recette du 2026-12-24, stack Docker démarrée, API de dev sur http://localhost:8080.
6 critères sur 6 validés. Aucun bug. Le contrat d'API correspond au code (route `_api_/me_get`
`GET /api/me`, règle `is_granted('IS_AUTHENTICATED_FULLY')`, groupe `current_user:read` avec les
quatre champs `id`, `email`, `roles`, `permissions`, schéma OpenAPI `CurrentUser-current_user.read`).

Jetons de dev obtenus par `POST /api/auth {"email": "...", "password": "password123"}` ; `$T` désigne
le jeton de `pilote@fleet.test`, `$A` celui de `admin@fleet.test`.

| Critère | Résultat | Test |
|---|---|---|
| Scénario : profil d'un utilisateur simple | ✅ | `tests/User/Functional/CurrentUserApiTest.php::testSimpleUserGetsProfileWithReadPermission`, `::testJsonLdProfile` |
| Scénario : profil d'un administrateur (permissions héritées) | ✅ | `CurrentUserApiTest::testAdminGetsInheritedPermissionsOnly`, `CurrentUserApiEdgeCasesTest::testPilotAndFleetCommanderGetNoInheritedRoleInPermissions` |
| Scénario : la liste suit la configuration | ✅ | `CurrentUserApiEdgeCasesTest::testNewPermissionAddedToRoleUserAppearsInProfile`, `::testPermissionsMatchRawRoleHierarchyConfigurationForEveryRole`, `tests/User/Unit/EffectivePermissionsTest.php::testNewPermissionInConfigurationAppearsWithoutCodeChange` |
| Scénario : accès anonyme refusé | ✅ | `CurrentUserApiTest::testAnonymousIsRejected`, `CurrentUserApiEdgeCasesTest::testErrorMessagesMatchContract` |
| Scénario : jeton expiré ou invalide | ✅ | `CurrentUserApiTest::testTamperedTokenIsRejected`, `::testExpiredTokenIsRejected`, `CurrentUserApiEdgeCasesTest::testErrorMessagesMatchContract`, `::testUnsignedTokenWithAlgNoneIsRejected` |
| Scénario : pas de donnée sensible | ✅ | `CurrentUserApiTest::testProfileExposesNoSensitiveData` |

Hors critères écrits (tous ✅, dans `tests/User/Functional/CurrentUserApiEdgeCasesTest.php`) :

| Cas | Test |
|---|---|
| Rôle attribué puis retiré après l'émission du jeton : visible au prochain appel, même jeton | `::testRoleAssignedOrRevokedAfterTokenIssuanceIsVisibleWithSameToken` |
| Jeton d'un utilisateur supprimé : 401 | `::testTokenOfDeletedUserIsRejected` |
| Jeton bien signé qui revendique `ROLE_ADMIN` dans ses claims : ignoré, rôles lus en base | `::testRolesClaimInTokenIsIgnored` |
| `roles` : `ROLE_USER` en premier puis ordre d'attribution, sans doublon ; `permissions` sans doublon | `::testRolesKeepAssignmentOrderWithRoleUserFirstAndPermissionsAreUnique` |
| `id` identique à `/api/users/{id}`, email en minuscules (inscrit en majuscules) | `::testIdIsTheSameAsInUsersResourceAndEmailIsLowercase` |
| Droits croisés : `?id=` / `?email=` / corps de requête ne permettent pas de lire le profil d'un autre | `::testQueryStringOrBodyCannotSelectAnotherUser` |
| `POST`, `PUT`, `PATCH`, `DELETE` : 405 et aucune modification (email, rôles) | `::testOtherMethodsAreNotAllowed` (4 cas) |

## Preuves (curl sur l'API de dev)

### Profil simple et administrateur
```
$ curl -H "Authorization: Bearer $T" -H 'Accept: application/json' localhost:8080/api/me
200 {"id":"01a2a882-66c3-7ca3-9446-174ae9a19909","email":"pilote@fleet.test","roles":["ROLE_USER"],"permissions":["ROLE_PERMISSION_RACE_READ"]}

$ curl -H "Authorization: Bearer $T" localhost:8080/api/me          # JSON-LD par défaut
200 {"@context":"/api/contexts/CurrentUser","@id":"/api/me","@type":"CurrentUser","id":"01a2a882-…","email":"pilote@fleet.test","roles":["ROLE_USER"],"permissions":["ROLE_PERMISSION_RACE_READ"]}

$ curl -H "Authorization: Bearer $A" -H 'Accept: application/json' localhost:8080/api/me
200 {"id":"01a2a882-36fe-78d6-9ea6-09a01e0014b6","email":"admin@fleet.test","roles":["ROLE_USER","ROLE_ADMIN"],"permissions":["ROLE_PERMISSION_RACE_READ","ROLE_PERMISSION_RACE_WRITE"]}
```

### Erreurs
```
sans en-tête                         → 401 {"code":401,"message":"JWT Token not found"}
Bearer vide / schéma Basic           → 401 {"code":401,"message":"JWT Token not found"}
Bearer not-a-jwt                     → 401 {"code":401,"message":"Invalid JWT Token"}
signature modifiée                   → 401 {"code":401,"message":"Invalid JWT Token"}
payload modifié (pilote→admin), même signature → 401 Invalid JWT Token
alg "none", sans signature           → 401 Invalid JWT Token
lexik:jwt:generate-token -t 1, après 3 s → 401 {"code":401,"message":"Expired JWT Token"}
lexik:jwt:generate-token -t 0 (sans exp) → 401 Invalid JWT Token
POST / PUT / PATCH / DELETE /api/me  → 405
Accept: application/xml ou text/html → 406
/api/me.json, /api/me.jsonld         → 404
```

### Permissions issues de `role_hierarchy`, sans liste en dur
- `src/User/Service/EffectivePermissions.php` filtre `RoleHierarchyInterface::getReachableRoleNames()`
  sur le préfixe `ROLE_PERMISSION_` ; aucune permission n'est citée dans `src/User/`.
- `debug:container App\User\Service\EffectivePermissions` : l'argument est `security.role_hierarchy`.
- Test de bout en bout : la hiérarchie du conteneur est remplacée par la configuration réelle plus
  `ROLE_PERMISSION_QA_NEW` sur `ROLE_USER` ; `/api/me` renvoie la nouvelle permission sans changer
  le code. Un second test recalcule pour chaque rôle la fermeture transitive du paramètre brut
  `security.role_hierarchy.roles` (pas le service utilisé par le code) et la compare à la réponse.
- `security.yaml` n'a pas été modifié sur l'environnement de dev pour ne pas perturber l'autre
  recette qui tournait en parallèle sur l'environnement de test.

### État en base à chaque appel (compte temporaire `qa-fleet003-27724@fleet.test`, supprimé ensuite)
```
inscription avec l'email en MAJUSCULES → email "qa-fleet003-27724@fleet.test"
GET /api/me                           → roles [ROLE_USER], permissions [RACE_READ]
admin : POST /users/{id}/roles PILOT   → roles [USER, PILOT], permissions [RACE_READ]   (même jeton)
admin : ROLE_ADMIN                     → roles [USER, PILOT, ADMIN], permissions [RACE_READ, RACE_WRITE]
admin : ROLE_FLEET_COMMANDER           → roles [USER, PILOT, ADMIN, FLEET_COMMANDER]
admin : DELETE …/roles/ROLE_ADMIN      → roles [USER, PILOT, FLEET_COMMANDER], permissions [RACE_READ]
ancien jeton : POST /api/races         → 403
DELETE FROM users WHERE id=…           → GET /api/me : 401 {"code":401,"message":"Invalid credentials."}
```

### Suites
```
$ make test     → OK (76 tests, 210 assertions)   dont tests/User : 33 tests, 86 assertions
$ make qa       → PHPStan sans erreur, PHP-CS-Fixer : 0 fichier à corriger
```
Un premier `make test` s'est arrêté sur « reset database », en même temps que la recette
FLEET-001 : relancé après une pause, il passe.

## Bugs

Aucun.

## Points à clarifier avec le PO

1. **Utilisateur supprimé** : le jeton d'un compte supprimé renvoie
   `401 {"code":401,"message":"Invalid credentials."}`. Ce message ne figure pas dans le tableau des
   erreurs du contrat. Faut-il l'y ajouter (le front doit-il le traiter comme une déconnexion) ?
2. **`HEAD` et `OPTIONS`** : le contrat dit « 405 pour toute autre méthode que `GET` ». En réalité
   `HEAD /api/me` renvoie 200 (comportement HTTP standard pour une route GET), et `OPTIONS` renvoie
   405 alors que l'en-tête `Allow` annonce `OPTIONS, HEAD, GET`. Cela vient d'API Platform / Symfony,
   et ce n'est pas propre à cette story. Faut-il préciser le contrat ?
3. **Requête anonyme avec une autre méthode** : `POST /api/me` sans jeton renvoie 405 (le routage
   passe avant le pare-feu), pas 401. Cohérent avec le contrat, mais pas précisé.

## Remarque pour le lead (traçabilité)

`tests/User/Functional/CurrentUserApiTest.php`, `tests/User/Unit/EffectivePermissionsTest.php` et
l'exclusion `src/*/Api/Resource/` de `config/services.yaml` sont déjà commités dans `1ea3c01`
(« outillage de tests… FLEET-001, FLEET-002 »), alors que le code qu'ils testent ne l'est pas
encore. Le commit FLEET-003 ne contiendra donc pas ces fichiers.

## Tests ajoutés

- `tests/User/Functional/CurrentUserApiEdgeCasesTest.php` (13 méthodes, 18 tests avec les data providers).
