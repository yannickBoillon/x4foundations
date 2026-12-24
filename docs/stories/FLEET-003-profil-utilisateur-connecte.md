# FLEET-003 — Profil et permissions de l'utilisateur connecté

Statut : en cours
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
(rempli par dev-back)

## Hors périmètre
- Modification du profil (email, mot de passe).
- Rafraîchissement du jeton (refresh token) : le jeton reste valable 1 heure.
- Consultation du profil d'un autre utilisateur (voir FLEET-025).
