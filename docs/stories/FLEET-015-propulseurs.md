# FLEET-015 — Propulseurs (API et écran)

Statut : prête
Priorité : moyenne
Périmètre : back + front

## Contexte
SPEC §1.7 : le propulseur apporte la manœuvrabilité. MODEL : `thruster` hérite de `equipment`
(poussée latérale, poussée de rotation). Reprend les règles communes aux équipements de FLEET-013.
Décision SPEC §1.7 (ex-question n° 7) : **aucune limite de taille** tant que la limitation aux
vaisseaux S et M n'a pas été vérifiée dans les fichiers du jeu (vérification suivie en SPEC §8, Q15).

## Récit
En tant que gestionnaire du référentiel, je veux gérer le catalogue des propulseurs afin de
décrire la manœuvrabilité disponible pour les vaisseaux.

## Règles métier
- Règles communes aux équipements (FLEET-013) : code unique parmi toutes les wares, nom, race
  obligatoire, Mk 1 à 3, filtres race / taille / Mk, section « Vendu par ».
- `size` : `S`, `M`, `L` ou `XL`, comme les autres équipements (`XS` refusé). Pas de restriction
  propre aux propulseurs.
- Champs propres (colonnes de MODEL.md, retenues pour démarrer, décision SPEC §1.7) :
  | Champ            | Obligatoire | Règle                     |
  |------------------|-------------|---------------------------|
  | `strafeThrust`   | oui         | nombre décimal > 0        |
  | `rotationThrust` | oui         | nombre décimal > 0        |

Écran — `/propulseurs`, conforme au modèle FLEET-006 avec page de détail :
- Colonnes : « Code », « Nom », « Race », « Taille », « Mk ».
- Le champ « Taille » du formulaire propose S, M, L et XL.
- Libellés : « Nouveau propulseur », « Propulseur créé. », « Propulseur modifié. »,
  « Propulseur supprimé. », « Supprimer le propulseur « <nom> » ? », vide « Aucun propulseur pour
  le moment. », erreur « Impossible de charger les propulseurs. ».

## Permissions
- `ROLE_PERMISSION_EQUIPMENT_READ` → `ROLE_USER`
- `ROLE_PERMISSION_EQUIPMENT_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`)
(permissions posées par FLEET-013)

## Critères d'acceptation
Scénario : création
  Quand un `ROLE_CATALOG_MANAGER` crée le propulseur `thruster_gen_s_allround_01_mk1` « Propulseur S Mk1 » :
    race argon, size S, mk 1, strafeThrust 120, rotationThrust 80
  Alors la réponse est 201 et renvoie ces valeurs avec la race (id, code, name)

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste, détail                        | anonyme     | 401     |
  | liste, détail                        | ROLE_USER   | 200     |
  | création, modification, suppression  | ROLE_USER   | 403     |
  | création, modification, suppression  | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |

Scénario : toutes les tailles acceptées
  Quand je crée un propulseur de taille L, puis un autre de taille XL (autres champs valides)
  Alors les deux réponses sont 201

Scénario : données invalides (422, violation sur le champ indiqué)
  | Donnée                      | Champ          |
  |-----------------------------|----------------|
  | strafeThrust 0              | strafeThrust   |
  | rotationThrust -1           | rotationThrust |
  | size « XS »                 | size           |
  | mk 4                        | mk             |
  | race absente ou inexistante | race           |

Scénario : code déjà utilisé par une ware
  Étant donné le moteur `engine_arg_m_allround_01_mk1`
  Quand je crée un propulseur avec ce code
  Alors la réponse est 409

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je crée, modifie puis supprime un propulseur depuis `/propulseurs`
  Alors j'obtiens « Propulseur créé. », « Propulseur modifié. », « Propulseur supprimé. »
  Et la liste « Taille » du formulaire propose exactement S, M, L, XL

Scénario : lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors `/propulseurs` n'affiche aucun bouton d'écriture et `/propulseurs/nouveau` affiche « Accès refusé »

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Limitation des propulseurs aux tailles S et M (à réintroduire par une story d'évolution si la
  vérification dans le jeu la confirme).
- Mods, prix, recette.
