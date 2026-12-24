# FLEET-003 — Profil et permissions de l'utilisateur connecté

Statut : terminée
Priorité : haute
Périmètre : back

## Contexte
Le front doit masquer les actions que l'utilisateur n'a pas le droit de faire (bouton
« Nouvelle race » sans `ROLE_PERMISSION_RACE_WRITE`, par exemple). Or le jeton JWT ne contient que
les rôles attribués, pas les permissions qui en découlent via `role_hierarchy`. Le front a donc
besoin d'un moyen de connaître l'identité et les permissions effectives de l'utilisateur connecté.

## Récit
En tant qu'utilisateur connecté, je veux que l'application connaisse mes permissions effectives
afin de ne me proposer que les actions que j'ai le droit de faire.

## Règles métier
- L'API expose le profil de l'utilisateur connecté : identifiant, email, rôles attribués
  (`ROLE_USER` compris) et **permissions effectives**.
- Les permissions effectives sont toutes les entrées `ROLE_PERMISSION_*` obtenues à partir des
  rôles de l'utilisateur, en suivant toute la hiérarchie de `role_hierarchy`. Elles sont triées
  par ordre alphabétique, sans doublon.
- Seules les permissions (`ROLE_PERMISSION_*`) figurent dans la liste `permissions` : les rôles
  hérités (ex. `ROLE_PILOT` pour un admin) n'y figurent pas.
- Jamais de donnée sensible (hash du mot de passe).
- Un utilisateur anonyme n'a pas de profil.

## Permissions
Aucune nouvelle permission : tout utilisateur connecté peut lire **son propre** profil.

## Critères d'acceptation
Scénario : profil d'un utilisateur simple
  Étant donné un utilisateur `pilote@example.com` qui n'a que `ROLE_USER`
  Quand il demande son profil avec son jeton
  Alors la réponse est 200
  Et elle contient son `id`, `email` = "pilote@example.com", `roles` = ["ROLE_USER"]
  Et `permissions` = ["ROLE_PERMISSION_RACE_READ"] (avec la configuration actuelle)

Scénario : profil d'un administrateur (permissions héritées)
  Étant donné un utilisateur qui a le rôle `ROLE_ADMIN`
  Quand il demande son profil
  Alors `permissions` contient "ROLE_PERMISSION_RACE_READ" et "ROLE_PERMISSION_RACE_WRITE"
  Et `permissions` ne contient ni "ROLE_PILOT" ni "ROLE_FLEET_COMMANDER" ni "ROLE_USER"

Scénario : la liste suit la configuration
  Étant donné qu'une nouvelle permission est ajoutée à `ROLE_USER` dans `role_hierarchy`
  Quand un utilisateur `ROLE_USER` demande son profil
  Alors la nouvelle permission apparaît sans autre modification de code

Scénario : accès anonyme refusé
  Quand une requête sans jeton demande le profil
  Alors la réponse est 401

Scénario : jeton expiré ou invalide
  Quand une requête avec un jeton expiré ou falsifié demande le profil
  Alors la réponse est 401

Scénario : pas de donnée sensible
  Quand un utilisateur demande son profil
  Alors la réponse ne contient aucun champ `password`, `passwordHash` ni équivalent

## Contrat d'API

### `GET /api/me` : profil de l'utilisateur connecté

- **Rôles autorisés** : tout utilisateur connecté (jeton JWT valide), sans permission dédiée.
  Règle API Platform : `is_granted('IS_AUTHENTICATED_FULLY')`.
- **En-têtes** : `Authorization: Bearer <JWT>` (obtenu par `POST /api/auth`).
  `Accept: application/json` pour un JSON brut, `application/ld+json` (défaut) pour du JSON-LD.
- **Entrée** : aucune (pas de paramètre, pas de corps).

Réponse `200` avec `Accept: application/json` :

```json
{
  "id": "01a2a882-36fe-78d6-9ea6-09a01e0014b6",
  "email": "admin@fleet.test",
  "roles": ["ROLE_USER", "ROLE_ADMIN"],
  "permissions": ["ROLE_PERMISSION_RACE_READ", "ROLE_PERMISSION_RACE_WRITE"]
}
```

Réponse `200` en JSON-LD (défaut) : mêmes champs, précédés de
`"@context": "/api/contexts/CurrentUser"`, `"@id": "/api/me"`, `"@type": "CurrentUser"`.

| Champ | Type | Description |
|---|---|---|
| `id` | string (UUID v7) | identifiant de l'utilisateur (le même que dans `/api/users/{id}`) |
| `email` | string | email, en minuscules |
| `roles` | string[] | rôles **attribués**, `ROLE_USER` toujours présent et en premier, puis les rôles dans l'ordre d'attribution (les rôles hérités par la hiérarchie n'y figurent pas) |
| `permissions` | string[] | permissions effectives `ROLE_PERMISSION_*`, calculées depuis `role_hierarchy`, triées par ordre alphabétique, sans doublon ; peut être vide |

Aucun autre champ (jamais de mot de passe ni de hash).

Type TypeScript conseillé pour le front :

```ts
type CurrentUser = { id: string; email: string; roles: string[]; permissions: string[] };
```

Erreurs (corps JSON de Lexik, `{"code": 401, "message": "..."}`) :

| Code | Cas | `message` |
|---|---|---|
| 401 | pas d'en-tête `Authorization` | `JWT Token not found` |
| 401 | jeton falsifié ou mal formé | `Invalid JWT Token` |
| 401 | jeton expiré (validité 1 h) | `Expired JWT Token` |
| 405 | autre méthode que `GET` | — |

Le profil reflète l'état en base à chaque appel : un rôle attribué ou retiré est visible au
prochain `GET /api/me`, sans nouveau jeton.

## Hors périmètre
- Modification du profil (email, mot de passe).
- Rafraîchissement du jeton (refresh token) : le jeton reste valable 1 heure.
- Consultation du profil d'un autre utilisateur (voir FLEET-025).
