# FLEET-021 — Matériaux (commodities) (API et écran)

Statut : prête
Priorité : basse
Périmètre : back + front

## Contexte
MODEL : `commodity` hérite de `ware` ; ce sont les matériaux utilisés dans les recettes de
fabrication (pièces de coque, claytronique, composants d'armes…). Décision SPEC §1.12
(ex-question n° 5) : matériaux et recettes dans le périmètre, en fin de backlog ; un matériau
n'a qu'un code et un nom.

## Récit
En tant que gestionnaire du référentiel, je veux gérer la liste des matériaux afin de pouvoir
décrire les recettes de fabrication des vaisseaux, équipements, mods et logiciels.

## Règles métier
- Règles communes des wares (FLEET-009) : code unique parmi toutes les wares, non modifiable ; nom
  obligatoire, espaces de bord retirés, 120 caractères maximum. Pas de race. Aucun autre champ.
- Seul le nom est modifiable.
- Liste triée par code, 30 par page.
- **Supprimer un matériau utilisé dans au moins une recette** : refusé (409, « Ce matériau est
  utilisé dans au moins une recette. »). Règle ajoutée par FLEET-022 (décision SPEC §1.13).
- Section « Vendu par » (FLEET-012) applicable ; supprimer un matériau supprime ses liens de
  disponibilité.
- Pas de prix pour les matériaux (SPEC §1.11) ni de recette (SPEC §1.12).

Écran — `/materiaux`, titre « Matériaux », conforme au modèle FLEET-006, avec une page de détail
`/materiaux/{id}` portant la section « Vendu par ». Libellés : « Nouveau matériau »,
« Matériau créé. », « Matériau modifié. », « Matériau supprimé. »,
« Supprimer le matériau « <nom> » ? », vide « Aucun matériau pour le moment. », erreur
« Impossible de charger les matériaux. ».

## Permissions
- `ROLE_PERMISSION_COMMODITY_READ` → `ROLE_USER`
- `ROLE_PERMISSION_COMMODITY_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`)

## Critères d'acceptation
Scénario : création
  Quand un `ROLE_CATALOG_MANAGER` crée le matériau `hullparts` « Pièces de coque »
  Alors la réponse est 201 avec `id`, `code` = "hullparts", `name` = "Pièces de coque"

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste, détail                        | anonyme     | 401     |
  | liste, détail                        | ROLE_USER   | 200     |
  | création, modification, suppression  | ROLE_USER   | 403     |
  | création, modification, suppression  | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |

Scénario : données invalides
  | Donnée                        | Attendu                     |
  |-------------------------------|-----------------------------|
  | code « Hull Parts »           | 422, violation sur `code`   |
  | code de 65 caractères         | 422, violation sur `code`   |
  | nom vide                      | 422, violation sur `name`   |
  | nom de 121 caractères         | 422, violation sur `name`   |
  | code déjà utilisé par une ware| 409                         |

Scénario : renommage
  Quand un `ROLE_CATALOG_MANAGER` renomme `hullparts` en « Pièces de coque renforcées »
  Alors la réponse est 200 et le code est inchangé

Scénario : identifiant inconnu
  Quand je lis, renomme ou supprime un matériau d'identifiant inconnu
  Alors la réponse est 404

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je crée, renomme puis supprime un matériau depuis `/materiaux`
  Alors j'obtiens « Matériau créé. », « Matériau modifié. », « Matériau supprimé. »

Scénario : lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors `/materiaux` n'affiche aucun bouton d'écriture et `/materiaux/nouveau` affiche « Accès refusé »

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Volume, type de stockage (conteneur, solide, liquide) et chaîne de production des matériaux.
- Prix des matériaux (SPEC §8, Q16).
- Stations et modules de production.
