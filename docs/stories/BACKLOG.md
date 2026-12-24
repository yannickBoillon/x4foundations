# Backlog — référentiel fleetApi (API + écrans d'administration)

Objectif : couvrir tout le référentiel de `docs/SPEC.md` et `docs/MODEL.md`, chaque ressource
avec son API (CRUD sécurisé par permissions) et son écran d'administration dans `frontend/`.

Statuts : `brouillon` = une question métier bloque (voir §3) ; `prête` = tout est tranché.
Une story `prête` qui dépend d'une story `brouillon` ne peut démarrer qu'après celle-ci.

## 1. Backlog ordonné

| N°  | Titre | Périmètre | Priorité | Dépend de | Statut | Bloquée par |
|-----|-------|-----------|----------|-----------|--------|-------------|
| [001](FLEET-001-outillage-tests-back.md) | Outillage de tests back et recette de l'API Races | back | haute | — | en recette | — |
| [002](FLEET-002-outillage-tests-front.md) | Outillage de tests front (Vitest, Playwright) | front | haute | — | terminée | — |
| [003](FLEET-003-profil-utilisateur-connecte.md) | Profil et permissions de l'utilisateur connecté | back | haute | 001 | en cours | — |
| [004](FLEET-004-front-connexion.md) | Front : connexion, déconnexion, client API | front | haute | 002, 003 | prête | — |
| [005](FLEET-005-front-layout-navigation.md) | Front : layout, navigation, permissions, états | front | haute | 004 | prête | — |
| [006](FLEET-006-admin-races.md) | Écran d'administration des races (modèle d'écran) | front | haute | 005 | prête | — |
| [007](FLEET-007-factions.md) | Factions (API + écran) | back + front | haute | 006 | prête | — |
| [008](FLEET-008-roles-de-vaisseau.md) | Rôles de vaisseau (API + écran) | back + front | haute | 006 | prête | — |
| [009](FLEET-009-modeles-de-vaisseaux-api.md) | Modèles de vaisseaux : API (pose la ware commune) | back | haute | 001, 008 | prête | — |
| [010](FLEET-010-modeles-de-vaisseaux-ecran.md) | Modèles de vaisseaux : écran | front | haute | 006, 009 | prête | — |
| [011](FLEET-011-emplacements.md) | Emplacements d'un modèle (API + écran) | back + front | haute | 010 | prête | — |
| [012](FLEET-012-disponibilite-par-faction.md) | Disponibilité par faction (API + écran) | back + front | haute | 007, 010 | prête | — |
| [013](FLEET-013-moteurs.md) | Moteurs (pose l'équipement commun) | back + front | moyenne | 012 | brouillon | Q6 |
| [014](FLEET-014-boucliers.md) | Boucliers | back + front | moyenne | 013 | brouillon | Q6 |
| [015](FLEET-015-propulseurs.md) | Propulseurs | back + front | moyenne | 013 | brouillon | Q6, Q7 |
| [016](FLEET-016-armes-tourelles.md) | Armes fixes et tourelles | back + front | moyenne | 013 | brouillon | Q6, Q8 |
| [017](FLEET-017-logiciels.md) | Logiciels | back + front | moyenne | 012 | brouillon | Q9 |
| [018](FLEET-018-logiciels-compatibles.md) | Logiciels acceptés par un modèle | back + front | moyenne | 010, 017 | prête | (attend 017) |
| [019](FLEET-019-mods-api.md) | Mods : API | back | moyenne | 012 | brouillon | Q10 |
| [020](FLEET-020-mods-ecran.md) | Mods : écran | front | moyenne | 019 | brouillon | Q10 |
| [021](FLEET-021-materiaux.md) | Matériaux (commodities) | back + front | basse | 012 | brouillon | Q5 |
| [022](FLEET-022-recettes.md) | Recettes de fabrication | back + front | basse | 021 (+ wares existantes) | brouillon | Q5 |
| [023](FLEET-023-prix-api.md) | Prix historisés : API | back | haute | 009 | brouillon | Q1, Q11 |
| [024](FLEET-024-prix-ecran.md) | Prix historisés : écran | front | haute | 010, 023 | brouillon | Q1, Q11 |
| [025](FLEET-025-admin-utilisateurs.md) | Administration des utilisateurs et rôles | back + front | basse | 005 | brouillon | Q13 |
| [026](FLEET-026-revue-des-roles.md) | Revue des rôles et de leurs permissions | back | moyenne | 025 | brouillon | Q2 |

Ordre recommandé : 001 → 006 (socle), puis 007, 008, 009 → 012. Les prix (023, 024) sont de
priorité haute et passent juste après 012 dès que Q1 et Q11 sont tranchées.

Parallélisation possible : 001 et 002 ; 003 avec 002 ; 007 et 008 ; une fois 009 livrée, le contrat
d'API figé permet de lancer 010 en parallèle de 011 côté back.

```
001 ─┬─► 003 ─┐
002 ─┴────────┴─► 004 ─► 005 ─► 006 ─┬─► 007 ──────────────┐
                                    └─► 008 ─► 009 ─► 010 ─┼─► 011
                                                       │   └─► 012 ─┬─► 013 ─► 014, 015, 016
                                                       │            ├─► 017 ─► 018
                                                       │            ├─► 019 ─► 020
                                                       │            └─► 021 ─► 022
                                                       └─► 023 ─► 024
                              005 ─► 025 ─► 026
```

## 2. Règles communes (rappel, détaillées dans les stories)

API :
- Toute lecture exige d'être connecté : sans jeton → 401 ; sans la permission → 403.
- Permissions `ROLE_PERMISSION_<RESSOURCE>_READ` / `_WRITE`. Rattachement **provisoire** :
  `_READ` → `ROLE_USER`, `_WRITE` → `ROLE_ADMIN` (comme `RACE`), jusqu'à FLEET-026.
- Codes : minuscules, chiffres et `_`, 64 caractères maximum, uniques, non modifiables.
  Les codes des wares sont uniques **parmi toutes les wares**.
- Noms : obligatoires, espaces de bord retirés, 120 caractères maximum.
- Validation → 422 avec violation par champ ; code déjà utilisé → 409 ; identifiant inconnu → 404 ;
  suppression → 204.
- Listes triées par code croissant, 30 éléments par page.
- Suppression d'un élément encore référencé → 409 (règle par défaut, question n° 12) ; les données
  qui composent un élément (emplacements, effets, liens de disponibilité, recette) disparaissent avec lui.

Écrans : modèle d'écran FLEET-006 (liste paginée, formulaires validés avant envoi, confirmation de
suppression, notifications, états chargement / vide / erreur, boutons d'écriture masqués sans la
permission, « Accès refusé » en accès direct).

Tableau des permissions prévues :

| Permission | Ressources | Story |
|---|---|---|
| `RACE_READ` / `RACE_WRITE` | races (existantes) | 001, 006 |
| `FACTION_READ` / `FACTION_WRITE` | factions | 007 |
| `SHIP_ROLE_READ` / `SHIP_ROLE_WRITE` | rôles de vaisseau | 008 |
| `SHIP_MODEL_READ` / `SHIP_MODEL_WRITE` | modèles, emplacements, logiciels acceptés | 009, 010, 011, 018 |
| `AVAILABILITY_READ` / `AVAILABILITY_WRITE` | disponibilité par faction | 012 |
| `EQUIPMENT_READ` / `EQUIPMENT_WRITE` | moteurs, boucliers, propulseurs, armes | 013–016 |
| `SOFTWARE_READ` / `SOFTWARE_WRITE` | logiciels | 017 |
| `MOD_READ` / `MOD_WRITE` | mods | 019, 020 |
| `COMMODITY_READ` / `COMMODITY_WRITE` | matériaux | 021 |
| `RECIPE_READ` / `RECIPE_WRITE` | recettes | 022 |
| `PRICE_READ` / `PRICE_WRITE` | prix | 023, 024 |
| `USER_READ` / `USER_ROLE_WRITE` | utilisateurs (→ `ROLE_ADMIN` uniquement) | 025 |

## 3. Questions ouvertes

Détail et recommandations dans `docs/SPEC.md` §8. Résumé des blocages :

| N° | Sujet | Bloque |
|----|-------|--------|
| 1  | Prix par faction | 023, 024 |
| 2  | Rôles à garder / créer | 026 |
| 3  | Prix d'un vaisseau configuré | — (plus tard) |
| 4  | Héritage JOINED | — (technique) |
| 5  | Matériaux et recettes dans le périmètre | 021, 022 |
| 6  | Caractéristiques des équipements | 013, 014, 015, 016 |
| 7  | Tailles des propulseurs | 015 |
| 8  | Familles d'armes | 016 |
| 9  | Types de logiciels, unicité (type, Mk) | 017 (et donc 018) |
| 10 | Effets des mods | 019, 020 |
| 11 | Correction des prix, historique d'une ware supprimée | 023, 024 |
| 12 | Suppression d'un élément référencé | — (règle prudente appliquée par défaut, à confirmer) |
| 13 | Retrait de son propre rôle administrateur | 025 |
| 14 | Cohérence rôle / taille d'un vaisseau | — (pas de contrôle par défaut, à confirmer) |

## 4. Hors backlog (plus tard)
- Consommables : missiles, drones, satellites, mines (SPEC §1.10, « à détailler plus tard »).
- Recherche multicritère Elasticsearch sur le catalogue.
- Import depuis les fichiers du jeu (SPEC §6).
- Configuration des vaisseaux par l'acheteur (SPEC §2).
