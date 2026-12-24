# FLEET-022 — Recettes de fabrication (API et écran)

Statut : prête
Priorité : basse
Périmètre : back + front

## Contexte
SPEC §1.5 (fabrication d'un modèle) et §1.8 (fabrication d'un mod) : une recette liste les
marchandises nécessaires à la construction. MODEL : `recipe_ingredient` relie une ware à des
matériaux (`commodity`) avec une quantité. Décision SPEC §1.12 (ex-question n° 5) : une liste
d'ingrédients par ware, sans durée de fabrication ni méthodes de production multiples.

## Récit
En tant que gestionnaire du référentiel, je veux décrire la recette de fabrication d'un élément
du catalogue afin de connaître les matériaux et quantités nécessaires à sa construction.

## Règles métier
- Une recette concerne un modèle de vaisseau, un équipement (moteur, bouclier, propulseur, arme),
  un mod ou un logiciel. Un matériau n'a pas de recette (la production des matériaux est hors
  périmètre).
- Une recette est une liste d'ingrédients : un matériau existant et une quantité entière > 0.
- Un même matériau au plus une fois par recette (422, « Ce matériau est déjà dans la recette. »).
- Une ware a au plus une recette ; une ware sans recette est autorisée.
- La recette est saisie et remplacée d'un bloc (toute la liste à la fois) ; une liste vide supprime
  la recette.
- Pas de durée de fabrication, pas de méthode de production multiple (par race).
- Supprimer une ware supprime sa recette (SPEC §1.13).
- Supprimer un matériau utilisé dans une recette : refusé (409, « Ce matériau est utilisé dans au
  moins une recette. »), décision SPEC §1.13.
- Ingrédients listés par nom de matériau.

Écran : section « Recette » sur la page de détail de chaque ware concernée (modèles de vaisseaux
et, selon les stories déjà livrées, moteurs, boucliers, propulseurs, armes, mods, logiciels) :
- Tableau « Matériau », « Quantité », trié par nom de matériau ; vide « Aucune recette définie. ».
- Avec la permission d'écriture : bouton « Modifier la recette » ouvrant un formulaire de lignes
  (Matériau, Quantité, « Ajouter un ingrédient », « Retirer », « Enregistrer », « Annuler »).
  Messages : « La quantité doit être un entier supérieur à 0. », « Ce matériau est déjà dans la
  recette. ». Notification « Recette enregistrée. ».
- Pas de section « Recette » sur la page de détail d'un matériau.

## Permissions
- `ROLE_PERMISSION_RECIPE_READ` → `ROLE_USER`
- `ROLE_PERMISSION_RECIPE_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`)
(permissions dédiées, distinctes de celles des fiches techniques, SPEC §4)
Proposer un matériau dans le formulaire demande aussi `ROLE_PERMISSION_COMMODITY_READ`.

## Critères d'acceptation
Scénario : saisie d'une recette
  Étant donné le modèle Behemoth Vanguard et les matériaux `hullparts`, `claytronics`
  Quand un `ROLE_CATALOG_MANAGER` enregistre la recette [hullparts × 1200, claytronics × 300]
  Alors la réponse est 200 et la recette du modèle contient ces 2 ingrédients

Scénario : recette d'un équipement, d'un mod ou d'un logiciel
  Quand j'enregistre la recette [hullparts × 10] sur un moteur, puis sur un mod, puis sur un logiciel
  Alors les trois réponses sont 200

Scénario : droits
  | Requête                     | Utilisateur | Attendu |
  |-----------------------------|-------------|---------|
  | lecture d'une recette       | anonyme     | 401     |
  | lecture d'une recette       | ROLE_USER   | 200     |
  | enregistrement              | ROLE_USER   | 403     |
  | enregistrement              | ROLE_CATALOG_MANAGER | 200 |

Scénario : données invalides (422, rien n'est enregistré)
  | Donnée                                  | Message |
  |-----------------------------------------|---------|
  | quantité 0 ou négative                  | — |
  | quantité décimale 1.5                   | — |
  | matériau inexistant                     | — |
  | même matériau deux fois                 | « Ce matériau est déjà dans la recette. » |
  | ingrédient qui n'est pas un matériau (ex. un moteur) | — |

Scénario : recette d'un matériau
  Quand j'enregistre une recette sur un matériau
  Alors la réponse est 422 « Un matériau ne peut pas avoir de recette. » et rien n'est enregistré

Scénario : ware inexistante
  Quand j'enregistre ou lis la recette d'une ware d'identifiant inconnu
  Alors la réponse est 404

Scénario : remplacement et suppression
  Étant donné la recette [hullparts × 1200, claytronics × 300]
  Quand j'enregistre une recette [hullparts × 1000]
  Alors seule cette ligne subsiste
  Quand j'enregistre une liste vide
  Alors la ware n'a plus de recette

Scénario : matériau utilisé
  Étant donné `hullparts` utilisé dans une recette
  Quand un `ROLE_CATALOG_MANAGER` supprime `hullparts`
  Alors la réponse est 409 « Ce matériau est utilisé dans au moins une recette. »
  Et le matériau existe toujours

Scénario : suppression d'une ware avec recette
  Étant donné le Behemoth Vanguard avec la recette [hullparts × 1200]
  Quand le modèle est supprimé
  Alors `hullparts` n'est plus utilisé et peut être supprimé (204)

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER` sur le détail du Behemoth Vanguard
  Alors je vois « Aucune recette définie. »
  Quand je clique sur « Modifier la recette », saisis hullparts × 1200 et claytronics × 300 puis « Enregistrer »
  Alors je vois « Recette enregistrée. » et le tableau des 2 ingrédients

Scénario : écran, validation
  Quand je saisis la quantité 0, ou deux fois le même matériau, puis « Enregistrer »
  Alors je vois respectivement « La quantité doit être un entier supérieur à 0. » ou
  « Ce matériau est déjà dans la recette. » et aucune requête n'est envoyée

Scénario : écran, lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors la section « Recette » est visible et le bouton « Modifier la recette » est absent

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Recettes des matériaux eux-mêmes (production des stations).
- Durée de fabrication, méthodes de production multiples par race.
- Calcul du coût de fabrication.
