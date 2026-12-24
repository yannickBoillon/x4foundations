# Backlog — référentiel fleetApi (API + écrans d'administration)

Objectif : couvrir tout le référentiel de `docs/SPEC.md` et `docs/MODEL.md`, chaque ressource
avec son API (CRUD sécurisé par permissions) et son écran d'administration dans `frontend/`.

Toutes les questions métier qui bloquaient le backlog ont été tranchées le 2026-12-24 (voir
`docs/SPEC.md` §7) : plus aucune story n'est en `brouillon`. Une story ne démarre qu'une fois ses
dépendances livrées.

## 1. Backlog ordonné

L'ordre du tableau est l'ordre de réalisation recommandé. FLEET-026 (création de
`ROLE_CATALOG_MANAGER`) est **avancée** juste après le socle back : toutes les stories qui ajoutent
une permission d'écriture au référentiel la rattachent directement à ce rôle.

FLEET-027 (erreurs client) est de priorité moyenne, mais elle est **placée avant 007** : elle fixe la
règle d'erreurs (SPEC §9) que toutes les stories d'écriture appliqueront, et elle corrige les bugs
BUG-2 à BUG-4 de la recette FLEET-001. Elle est uniquement back : elle peut être menée en parallèle
de 004, 005 et 006.

| N°  | Titre | Périmètre | Priorité | Dépend de | Statut | Bloquée par |
|-----|-------|-----------|----------|-----------|--------|-------------|
| [001](FLEET-001-outillage-tests-back.md) | Outillage de tests back et recette de l'API Races | back | haute | — | terminée | — |
| [002](FLEET-002-outillage-tests-front.md) | Outillage de tests front (Vitest, Playwright) | front | haute | — | terminée | — |
| [003](FLEET-003-profil-utilisateur-connecte.md) | Profil et permissions de l'utilisateur connecté | back | haute | 001 | terminée | — |
| [026](FLEET-026-revue-des-roles.md) | Revue des rôles : création du gestionnaire du référentiel | back | haute | 001, 003 | prête | — |
| [004](FLEET-004-front-connexion.md) | Front : connexion, déconnexion, client API | front | haute | 002, 003 | prête | — |
| [005](FLEET-005-front-layout-navigation.md) | Front : layout, navigation, permissions, états | front | haute | 004 | prête | — |
| [006](FLEET-006-admin-races.md) | Écran d'administration des races (modèle d'écran) | front | haute | 005, 026 | prête | — |
| [027](FLEET-027-erreurs-client.md) | Erreurs client : jamais de 500, 400 ou 422 selon le cas | back | moyenne | 001 | prête | — |
| [007](FLEET-007-factions.md) | Factions (API + écran) | back + front | haute | 006, 026, 027 | prête | — |
| [008](FLEET-008-roles-de-vaisseau.md) | Rôles de vaisseau (API + écran) | back + front | haute | 006, 026, 027 | prête | — |
| [009](FLEET-009-modeles-de-vaisseaux-api.md) | Modèles de vaisseaux : API (pose la ware commune) | back | haute | 001, 008 | prête | — |
| [010](FLEET-010-modeles-de-vaisseaux-ecran.md) | Modèles de vaisseaux : écran | front | haute | 006, 009 | prête | — |
| [011](FLEET-011-emplacements.md) | Emplacements d'un modèle (API + écran) | back + front | haute | 010 | prête | — |
| [012](FLEET-012-disponibilite-par-faction.md) | Disponibilité par faction (API + écran) | back + front | haute | 007, 010 | prête | — |
| [023](FLEET-023-prix-api.md) | Prix historisés : API | back | haute | 009 | prête | — |
| [024](FLEET-024-prix-ecran.md) | Prix historisés : écran | front | haute | 010, 023 | prête | — |
| [013](FLEET-013-moteurs.md) | Moteurs (pose l'équipement commun) | back + front | moyenne | 012 | prête | — |
| [014](FLEET-014-boucliers.md) | Boucliers | back + front | moyenne | 013 | prête | — |
| [015](FLEET-015-propulseurs.md) | Propulseurs | back + front | moyenne | 013 | prête | — |
| [016](FLEET-016-armes-tourelles.md) | Armes fixes et tourelles | back + front | moyenne | 013 | prête | — |
| [017](FLEET-017-logiciels.md) | Logiciels | back + front | moyenne | 012 | prête | — |
| [018](FLEET-018-logiciels-compatibles.md) | Logiciels acceptés par un modèle | back + front | moyenne | 010, 017 | prête | — |
| [019](FLEET-019-mods-api.md) | Mods : API | back | moyenne | 012 | prête | — |
| [020](FLEET-020-mods-ecran.md) | Mods : écran | front | moyenne | 019 | prête | — |
| [021](FLEET-021-materiaux.md) | Matériaux (commodities) | back + front | basse | 012 | prête | — |
| [022](FLEET-022-recettes.md) | Recettes de fabrication | back + front | basse | 021 (+ wares existantes) | prête | — |
| [025](FLEET-025-admin-utilisateurs.md) | Administration des utilisateurs et rôles | back + front | basse | 005, 026, 027 | prête | — |

Ordre recommandé : socle (001, 002, 003, puis 026) → 004 → 005 → 006, avec 027 en parallèle côté
back, puis 007, 008, 009 → 012, puis les prix (023, 024, priorité haute), puis équipements,
logiciels et mods (013 → 020), enfin matériaux et recettes (021, 022). 025 peut être réalisée à
tout moment après 005, 026 et 027.

Parallélisation possible : 026 avec 004 et 005 (une fois 001 et 003 livrées) ; 027 avec 004, 005 et
006 (une fois 001 livrée) ; 007 et 008 ; une fois 009
livrée, le contrat d'API figé permet de lancer 010 en parallèle de 011 côté back, et 023 en
parallèle de 010 à 012 ; 014, 015 et 016 en parallèle une fois 013 livrée.

```
001 ───► 003 ─┬─► 026
002 ──────────┴─► 004 ─► 005 ─┬─► 006* ─┬─► 007* ─────────────┐
                              │         └─► 008* ─► 009 ─► 010 ┼─► 011
                              │                      │         └─► 012 ─┬─► 013 ─► 014, 015, 016
                              │                      │                  ├─► 017 ─► 018
                              │                      │                  ├─► 019 ─► 020
                              │                      │                  └─► 021 ─► 022
                              │                      └─► 023 ─► 024 (+ 010)
                              └─► 025*
001 ─► 027 ──► 007, 008, 025 (règle d'erreurs client)
```
`*` : dépend aussi de 026 (création de `ROLE_CATALOG_MANAGER`). 007, 008 et 025 dépendent aussi de
027 ; les stories d'API suivantes en héritent par 007 et 008.

## 2. Règles communes (rappel, détaillées dans les stories)

API :
- Toute lecture exige d'être connecté : sans jeton → 401 ; sans la permission → 403.
- Permissions `ROLE_PERMISSION_<RESSOURCE>_READ` / `_WRITE`, rattachées selon la décision de
  SPEC §4 :
  - `*_READ` du référentiel → `ROLE_USER` ;
  - `*_WRITE` du référentiel (y compris prix, disponibilité, recettes) → `ROLE_CATALOG_MANAGER`
    (créé par FLEET-026) ;
  - `ROLE_ADMIN` hérite de `ROLE_CATALOG_MANAGER` et reçoit seul les permissions `USER_*` ;
  - `ROLE_PILOT` et `ROLE_FLEET_COMMANDER` : aucune permission propre.

  Les scénarios d'écriture sont joués en `ROLE_CATALOG_MANAGER` et doivent aussi passer en
  `ROLE_ADMIN`.
- Codes : minuscules, chiffres et `_`, 64 caractères maximum, uniques, non modifiables.
  Les codes des wares sont uniques **parmi toutes les wares**.
- Noms : obligatoires, espaces de bord retirés, 120 caractères maximum.
- Validation → 422 avec violation par champ ; code déjà utilisé → 409 ; identifiant inconnu → 404 ;
  suppression → 204.
- Erreurs client (SPEC §9, FLEET-027) : jamais de 500 ; corps illisible → 400 ; mauvais type JSON
  → 422 sur le champ ; champs inconnus ou en lecture seule ignorés ; noms normalisés avant
  validation.
- Listes triées par code croissant, 30 éléments par page.
- Suppression d'un élément encore référencé → 409 avec un message explicite (SPEC §1.13) ; les
  données qui composent un élément (emplacements, effets, liens de disponibilité, logiciels
  acceptés, recette, historique de prix) disparaissent avec lui.
- Aucun contrôle de cohérence entre rôle et taille d'un vaisseau (SPEC §1.4).

Écrans : modèle d'écran FLEET-006 (liste paginée, formulaires validés avant envoi, confirmation de
suppression, notifications, états chargement / vide / erreur, boutons d'écriture masqués sans la
permission, « Accès refusé » en accès direct).

Tableau des permissions :

| Permission | Ressources | Lecture | Écriture | Story |
|---|---|---|---|---|
| `RACE_READ` / `RACE_WRITE` | races (existantes) | `ROLE_USER` | `ROLE_CATALOG_MANAGER` (déplacée par 026) | 001, 006, 026 |
| `FACTION_READ` / `FACTION_WRITE` | factions | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 007 |
| `SHIP_ROLE_READ` / `SHIP_ROLE_WRITE` | rôles de vaisseau | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 008 |
| `SHIP_MODEL_READ` / `SHIP_MODEL_WRITE` | modèles, emplacements, logiciels acceptés | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 009, 010, 011, 018 |
| `AVAILABILITY_READ` / `AVAILABILITY_WRITE` | disponibilité par faction | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 012 |
| `EQUIPMENT_READ` / `EQUIPMENT_WRITE` | moteurs, boucliers, propulseurs, armes | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 013–016 |
| `SOFTWARE_READ` / `SOFTWARE_WRITE` | logiciels | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 017 |
| `MOD_READ` / `MOD_WRITE` | mods | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 019, 020 |
| `COMMODITY_READ` / `COMMODITY_WRITE` | matériaux | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 021 |
| `RECIPE_READ` / `RECIPE_WRITE` | recettes | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 022 |
| `PRICE_READ` / `PRICE_WRITE` | prix | `ROLE_USER` | `ROLE_CATALOG_MANAGER` | 023, 024 |
| `USER_READ` / `USER_ROLE_WRITE` | utilisateurs | `ROLE_ADMIN` | `ROLE_ADMIN` | 025 |

## 3. Questions ouvertes

Aucune question ne bloque le backlog. Restent ouvertes, sans story bloquée (détail dans
`docs/SPEC.md` §8) :

| N°  | Sujet | Bloque |
|-----|-------|--------|
| Q3  | Prix d'un vaisseau configuré (min / moyen / max) | — (configuration par l'acheteur, plus tard) |
| Q15 | Vérifications dans les fichiers du jeu (tailles des propulseurs, familles d'armes, types de logiciels, caractéristiques des mods, rôles de vaisseau) | — (corrections par stories d'évolution) |
| Q16 | Prix des matériaux | — (plus tard) |

## 4. Hors backlog (plus tard)
- Consommables : missiles, drones, satellites, mines (SPEC §1.10, « à détailler plus tard »).
- Recherche multicritère Elasticsearch sur le catalogue.
- Import depuis les fichiers du jeu (SPEC §6).
- Configuration des vaisseaux par l'acheteur (SPEC §2).
- Prix par faction (SPEC §1.11).
