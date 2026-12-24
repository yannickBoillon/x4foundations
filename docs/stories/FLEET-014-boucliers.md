# FLEET-014 — Boucliers (API et écran)

Statut : prête
Priorité : moyenne
Périmètre : back + front

## Contexte
SPEC §1.7 : le bouclier a une capacité, une vitesse de recharge et un délai de recharge. MODEL :
`shield` hérite de `equipment`. Reprend les règles communes aux équipements posées par FLEET-013.

## Récit
En tant qu'administrateur du référentiel, je veux gérer le catalogue des boucliers afin de décrire
la protection disponible pour les vaisseaux.

## Règles métier
- Règles communes aux équipements (FLEET-013) : code, nom, race obligatoire, taille S/M/L/XL, Mk 1 à 3,
  filtres race / taille / Mk, section « Vendu par ».
- Champs propres (colonnes de MODEL.md, retenues pour démarrer, décision SPEC §1.7) :
  | Champ           | Obligatoire | Règle                                   |
  |-----------------|-------------|-----------------------------------------|
  | `capacity`      | oui         | entier > 0 (points de bouclier)         |
  | `rechargeRate`  | oui         | nombre décimal > 0 (points par seconde) |
  | `rechargeDelay` | oui         | nombre décimal ≥ 0 (secondes)           |

Écran — `/boucliers`, conforme au modèle FLEET-006 avec page de détail :
- Colonnes : « Code », « Nom », « Race », « Taille », « Mk », « Capacité ».
- Libellés : « Nouveau bouclier », « Bouclier créé. », « Bouclier modifié. », « Bouclier supprimé. »,
  « Supprimer le bouclier « <nom> » ? », vide « Aucun bouclier pour le moment. », erreur
  « Impossible de charger les boucliers. ».

## Permissions
- `ROLE_PERMISSION_EQUIPMENT_READ` → `ROLE_USER`
- `ROLE_PERMISSION_EQUIPMENT_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`)
(permissions posées par FLEET-013)

## Critères d'acceptation
Scénario : création
  Quand un `ROLE_CATALOG_MANAGER` crée le bouclier `shield_arg_m_standard_01_mk1` « Bouclier M Mk1 » :
    race argon, size M, mk 1, capacity 4000, rechargeRate 120.5, rechargeDelay 0.5
  Alors la réponse est 201 et renvoie ces valeurs

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste, détail                        | anonyme     | 401     |
  | liste, détail                        | ROLE_USER   | 200     |
  | création, modification, suppression  | ROLE_USER   | 403     |
  | création, modification, suppression  | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |

Scénario : données invalides (422, violation sur le champ indiqué)
  | Donnée                      | Champ         |
  |-----------------------------|---------------|
  | capacity 0                  | capacity      |
  | rechargeRate 0              | rechargeRate  |
  | rechargeDelay -0.1          | rechargeDelay |
  | mk 4                        | mk            |
  | size « XS »                 | size          |
  | race absente ou inexistante | race          |

Scénario : rechargeDelay nul accepté
  Quand je crée un bouclier avec rechargeDelay 0 (autres champs valides)
  Alors la réponse est 201

Scénario : code déjà utilisé par une ware
  Étant donné le moteur `engine_arg_m_allround_01_mk1`
  Quand je crée un bouclier avec ce code
  Alors la réponse est 409

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je crée, modifie puis supprime un bouclier depuis `/boucliers`
  Alors j'obtiens « Bouclier créé. », « Bouclier modifié. », « Bouclier supprimé. »
  Et en `ROLE_USER` l'écran est en lecture seule

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Groupes de boucliers (portés par les emplacements, FLEET-011).
- Mods de bouclier, prix.
