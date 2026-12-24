# FLEET-012 — Disponibilité par faction (API et écran)

Statut : prête
Priorité : haute
Périmètre : back + front

## Contexte
SPEC §1.2 bis : comme dans le jeu, un modèle de vaisseau, un équipement, un mod ou un logiciel
n'est vendu que par certaines factions. MODEL : table de liaison `ware_faction`, portée par la
ware commune, donc valable pour tous les sous-types. Cette story livre la règle pour toutes les
wares et l'intègre au premier écran de ware existant (modèles de vaisseaux) ; les écrans de wares
suivants (FLEET-013 et suivantes) réutilisent la même section.

## Récit
En tant qu'administrateur du référentiel, je veux indiquer quelles factions vendent chaque élément
du catalogue afin que le référentiel reflète la disponibilité du jeu et prépare la configuration
par l'acheteur.

## Règles métier
- Pour une ware, on gère une liste de factions vendeuses : consulter, ajouter une faction, retirer
  une faction.
- Une ware peut n'être vendue par aucune faction (ex. vaisseaux xénons) : liste vide autorisée.
- Une même faction ne peut figurer qu'une fois pour une ware : un ajout en double est refusé (409,
  « Cette faction vend déjà cet élément. »).
- Retirer une faction qui ne vend pas la ware : 404.
- Supprimer une ware supprime ses liens de disponibilité.
- **Supprimer une faction qui vend au moins une ware** : refusé (409, « Cette faction vend au moins
  un élément du catalogue. »). Décision SPEC §1.13.
- On peut aussi consulter, pour une faction, la liste des wares qu'elle vend (code, nom, type).
- Factions listées par nom.

Écran :
- Section « Vendu par » sur la page de détail d'un modèle de vaisseau (puis de chaque ware) :
  liste des factions (nom et race), vide « Vendu par aucune faction. ».
- Avec la permission d'écriture : liste déroulante des factions **pas encore** présentes + bouton
  « Ajouter », et « Retirer » sur chaque faction (sans confirmation). Notifications
  « Faction ajoutée. », « Faction retirée. ».
- Sur l'écran des factions (FLEET-007), le nom d'une faction devient un lien vers un détail
  `/factions/{id}` qui affiche sa race et la section « Éléments vendus » (code, nom, type de ware
  en français : Modèle de vaisseau, Moteur, Bouclier, Propulseur, Arme, Logiciel, Mod, Matériau ;
  seuls les types déjà livrés apparaissent), vide
  « Cette faction ne vend aucun élément. ».

## Permissions
La disponibilité est une donnée commerciale, gérée à part de la fiche technique (comme les prix) :
- `ROLE_PERMISSION_AVAILABILITY_READ` → `ROLE_USER`
- `ROLE_PERMISSION_AVAILABILITY_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`)
(permissions dédiées confirmées, SPEC §4)

## Critères d'acceptation
Scénario : ajout d'une faction vendeuse
  Étant donné le modèle Behemoth Vanguard et la faction `argon_federation`
  Quand un `ROLE_CATALOG_MANAGER` ajoute `argon_federation` aux vendeurs du modèle
  Alors la réponse est 201
  Et la liste des vendeurs du modèle contient « Fédération Argon »

Scénario : droits
  | Requête                                | Utilisateur | Attendu |
  |----------------------------------------|-------------|---------|
  | vendeurs d'une ware, wares d'une faction | anonyme   | 401     |
  | vendeurs d'une ware, wares d'une faction | ROLE_USER | 200     |
  | ajout, retrait                         | ROLE_USER   | 403     |
  | ajout, retrait                         | ROLE_CATALOG_MANAGER | 201 / 204 |

Scénario : doublon
  Étant donné `argon_federation` vend déjà le modèle
  Quand je l'ajoute à nouveau
  Alors la réponse est 409 « Cette faction vend déjà cet élément. »

Scénario : références invalides
  | Cas                                   | Attendu                       |
  |---------------------------------------|-------------------------------|
  | faction absente ou inexistante        | 422, violation sur `faction`  |
  | ware inexistante                      | 404                           |
  | retrait d'une faction non vendeuse    | 404                           |

Scénario : retrait
  Quand un `ROLE_CATALOG_MANAGER` retire `argon_federation` des vendeurs du modèle
  Alors la réponse est 204 et la liste des vendeurs ne la contient plus

Scénario : wares vendues par une faction
  Étant donné `argon_federation` vend 2 modèles de vaisseaux
  Quand je consulte les éléments vendus par `argon_federation`
  Alors je reçois ces 2 éléments avec leur code, nom et type

Scénario : suppression d'une faction vendeuse
  Étant donné `argon_federation` vend au moins un élément
  Quand un `ROLE_CATALOG_MANAGER` supprime la faction
  Alors la réponse est 409 « Cette faction vend au moins un élément du catalogue. »

Scénario : suppression d'une ware
  Étant donné un modèle vendu par 2 factions
  Quand le modèle est supprimé
  Alors les 2 factions ne le listent plus dans leurs éléments vendus et peuvent être supprimées

Scénario : écran, ajout et retrait
  Étant donné que je suis `ROLE_CATALOG_MANAGER` sur le détail du Behemoth Vanguard, vendu par aucune faction
  Alors je vois « Vendu par aucune faction. »
  Quand je choisis « Fédération Argon » et clique sur « Ajouter »
  Alors je vois « Faction ajoutée. » et « Fédération Argon » dans la section
  Et « Fédération Argon » n'est plus proposée dans la liste déroulante
  Quand je clique sur « Retirer »
  Alors je vois « Faction retirée. »

Scénario : écran, lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors la section « Vendu par » n'affiche ni liste déroulante, ni « Ajouter », ni « Retirer »

Scénario : écran, détail d'une faction
  Quand j'ouvre `/factions/{id}` de `argon_federation`
  Alors je vois sa race et la section « Éléments vendus » avec le Behemoth Vanguard de type « Modèle de vaisseau »

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Prix différent selon la faction (écarté pour l'instant, SPEC §1.11).
- Conditions de vente (réputation minimale, licences).
- Choix de la faction par l'acheteur (configuration, plus tard).
