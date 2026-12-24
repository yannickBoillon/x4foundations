# FLEET-008 — Rôles de vaisseau (API et écran)

Statut : prête
Priorité : haute
Périmètre : back + front

## Contexte
SPEC §1.4 : le rôle (catégorie) est la fonction d'un vaisseau, distincte de sa taille : chasseur
léger, chasseur lourd, intercepteur, éclaireur, cargo, mineur, corvette, canonnière, frégate,
destroyer, ravitailleur, porte-vaisseaux, cuirassé, constructeur… MODEL : table `ship_role`
(code, nom), sans lien avec la taille. Un même rôle (ex. « cargo ») sert pour plusieurs tailles.
À ne pas confondre avec les rôles des utilisateurs.

## Récit
En tant qu'administrateur du référentiel, je veux gérer la liste des rôles de vaisseau afin de
pouvoir classer les modèles de vaisseaux.

## Règles métier
- Même structure et mêmes règles que les races : `code` (règles des codes du référentiel, unique
  parmi les rôles de vaisseau, non modifiable), `name` (obligatoire, 120 caractères maximum,
  seul champ modifiable).
- Liste triée par code croissant, 30 par page.
- Aucun contrôle de cohérence entre rôle et taille (décision SPEC §1.4).
- Suppression d'un rôle utilisé par un modèle de vaisseau : refusée (règle ajoutée par FLEET-009).

Écran — `/roles-de-vaisseau`, titre « Rôles de vaisseau », strictement conforme au modèle FLEET-006.
Libellés : « Nouveau rôle », « Rôle créé. », « Rôle modifié. », « Rôle supprimé. »,
« Supprimer le rôle « <nom> » ? », vide « Aucun rôle de vaisseau pour le moment. », erreur
« Impossible de charger les rôles de vaisseau. ». Entrée de menu « Rôles de vaisseau ».

## Permissions
- `ROLE_PERMISSION_SHIP_ROLE_READ` → `ROLE_USER`
- `ROLE_PERMISSION_SHIP_ROLE_WRITE` → `ROLE_CATALOG_MANAGER` (créé par FLEET-026, hérité par `ROLE_ADMIN`)

## Critères d'acceptation
Scénario : création
  Quand un `ROLE_CATALOG_MANAGER` crée le rôle `destroyer` « Destroyer »
  Alors la réponse est 201 avec `id`, `code` = "destroyer", `name` = "Destroyer"

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste, détail                        | anonyme     | 401     |
  | liste, détail                        | ROLE_USER   | 200     |
  | création, modification, suppression  | ROLE_USER   | 403     |
  | création, modification, suppression  | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |
  | création, modification, suppression  | ROLE_ADMIN  | 201 / 200 / 204 |

Scénario : données invalides
  | Donnée                    | Attendu                     |
  |---------------------------|-----------------------------|
  | code « Light Fighter »    | 422, violation sur `code`   |
  | code de 65 caractères     | 422, violation sur `code`   |
  | nom vide                  | 422, violation sur `name`   |
  | nom de 121 caractères     | 422, violation sur `name`   |
  | code déjà utilisé         | 409                         |

Scénario : renommage
  Quand un `ROLE_CATALOG_MANAGER` renomme `destroyer` en « Destroyer lourd »
  Alors la réponse est 200, `name` = "Destroyer lourd", `code` = "destroyer"

Scénario : identifiant inconnu
  Quand je lis, renomme ou supprime un rôle d'identifiant inconnu
  Alors la réponse est 404

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je crée, renomme puis supprime un rôle depuis `/roles-de-vaisseau`
  Alors j'obtiens successivement « Rôle créé. », « Rôle modifié. », « Rôle supprimé. »
  Et en `ROLE_USER` la liste est en lecture seule (aucun bouton d'écriture)

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Association rôle / tailles autorisées.
- Saisie de la liste des rôles du jeu (faite par l'utilisateur).
