# FLEET-026 — Revue des rôles : création du gestionnaire du référentiel

Statut : prête
Priorité : haute
Périmètre : back

## Contexte
SPEC §4 (décision du 2026-12-24, ex-question n° 2) : les droits du référentiel sont répartis
entre `ROLE_USER` (lecture), un nouveau rôle `ROLE_CATALOG_MANAGER` (écriture du référentiel,
y compris prix, disponibilité et recettes) et `ROLE_ADMIN` (gestionnaire + administration des
utilisateurs). `ROLE_PILOT` et `ROLE_FLEET_COMMANDER` sont conservés sans permission propre.

Cette story crée le rôle **avant** les stories qui ajoutent des permissions d'écriture au
référentiel (FLEET-007 et suivantes) : chacune rattachera directement sa permission `*_WRITE` à
`ROLE_CATALOG_MANAGER`. Elle ne fait que réorganiser la hiérarchie existante (seules les
permissions `RACE_*` existent aujourd'hui). Comme le code ne vérifie que des permissions, seuls
`role_hierarchy` et l'énumération des rôles sont concernés.

## Récit
En tant que responsable de l'application, je veux un rôle dédié à la tenue du référentiel afin
de confier cette tâche sans donner tous les droits d'administration.

## Règles métier
- Nouveau rôle `ROLE_CATALOG_MANAGER`, attribuable à un utilisateur comme les autres vrais rôles
  (énumération des rôles), avec l'API existante d'attribution des rôles.
- Hiérarchie attendue après la story :
  - `ROLE_USER` : `ROLE_PERMISSION_RACE_READ` (inchangé) ;
  - `ROLE_CATALOG_MANAGER` : `ROLE_USER` + `ROLE_PERMISSION_RACE_WRITE` ;
  - `ROLE_PILOT` : `ROLE_USER` (inchangé, aucune permission propre) ;
  - `ROLE_FLEET_COMMANDER` : `ROLE_PILOT` (inchangé, aucune permission propre) ;
  - `ROLE_ADMIN` : `ROLE_CATALOG_MANAGER` + `ROLE_FLEET_COMMANDER` (il conserve donc toutes ses
    permissions actuelles).
- `ROLE_PERMISSION_RACE_WRITE` n'est plus rattachée directement à `ROLE_ADMIN` : il l'obtient
  par `ROLE_CATALOG_MANAGER`.
- Règle pour toutes les stories suivantes : toute nouvelle permission `*_READ` du référentiel est
  rattachée à `ROLE_USER`, toute nouvelle permission `*_WRITE` du référentiel (y compris
  `AVAILABILITY_WRITE`, `RECIPE_WRITE`, `PRICE_WRITE`) à `ROLE_CATALOG_MANAGER`. Les permissions
  d'administration des utilisateurs (FLEET-025) sont rattachées à `ROLE_ADMIN` seul.

## Permissions
Aucune nouvelle permission : réorganisation du rattachement.

## Critères d'acceptation
Scénario : le gestionnaire écrit dans le référentiel
  Étant donné un utilisateur `catalogue@example.com` avec `ROLE_USER` et `ROLE_CATALOG_MANAGER`
  Quand il crée la race `xenon` « Xénon »
  Alors la réponse est 201
  Quand il renomme puis supprime cette race
  Alors les réponses sont 200 puis 204

Scénario : le gestionnaire n'administre pas les utilisateurs
  Étant donné `catalogue@example.com` avec `ROLE_CATALOG_MANAGER`
  Quand il demande la liste des utilisateurs
  Alors la réponse est 403
  Quand il tente d'attribuer un rôle à un autre utilisateur
  Alors la réponse est 403

Scénario : profil du gestionnaire (FLEET-003)
  Étant donné `catalogue@example.com` avec `ROLE_USER` et `ROLE_CATALOG_MANAGER`
  Quand il consulte son profil
  Alors `roles` contient "ROLE_USER" et "ROLE_CATALOG_MANAGER"
  Et `permissions` = ["ROLE_PERMISSION_RACE_READ", "ROLE_PERMISSION_RACE_WRITE"]

Scénario : attribution du rôle
  Quand un administrateur attribue `ROLE_CATALOG_MANAGER` à `pilote@example.com`
  Alors la réponse est 200 et le rôle apparaît dans ses rôles

Scénario : rôle inconnu refusé
  Quand un administrateur attribue `ROLE_CATALOG_ADMIN` (rôle inexistant) à un utilisateur
  Alors la réponse est 422

Scénario : l'administrateur garde ses droits (non-régression)
  Étant donné un utilisateur avec `ROLE_ADMIN` seulement (en plus de `ROLE_USER`)
  Quand il crée, renomme et supprime une race
  Alors les réponses sont 201, 200, 204
  Et son profil contient "ROLE_PERMISSION_RACE_READ" et "ROLE_PERMISSION_RACE_WRITE"

Scénario : rôles sans permission propre
  Étant donné un utilisateur avec `ROLE_PILOT` ou `ROLE_FLEET_COMMANDER`
  Quand il crée une race
  Alors la réponse est 403
  Et son profil a `permissions` = ["ROLE_PERMISSION_RACE_READ"]

Scénario : non-régression des tests existants
  Les tests de droits de FLEET-001 et FLEET-003 passent toujours pour `ROLE_USER` et `ROLE_ADMIN`.

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Écran d'administration des utilisateurs et libellé français des rôles (FLEET-025).
- Suppression de `ROLE_PILOT` et `ROLE_FLEET_COMMANDER` (conservés jusqu'à la gestion de flotte).
- Rôles et permissions modifiables à chaud (ils restent dans la configuration).
- Droits liés aux flottes (propriétaire d'une flotte, Voter).
