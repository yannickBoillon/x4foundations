# FLEET-017 — Logiciels (API et écran)

Statut : prête
Priorité : moyenne
Périmètre : back + front

## Contexte
SPEC §1.9 : logiciels installables sur un vaisseau, avec un niveau (Mk1, Mk2…). MODEL : `software`
hérite de `ware` (type de logiciel et Mk). Chaque niveau d'un logiciel est une ware distincte (ex.
« Scanner longue portée Mk1 » et « Scanner longue portée Mk2 »), avec son propre prix et sa
disponibilité. Décision SPEC §1.9 (ex-question n° 9) : liste fermée de 6 types, un seul logiciel
par couple (type, Mk).

## Récit
En tant que gestionnaire du référentiel, je veux gérer le catalogue des logiciels et de leurs
niveaux afin de pouvoir indiquer ensuite ceux qu'un modèle de vaisseau peut recevoir.

## Règles métier
- Règles communes des wares (FLEET-009) : code unique parmi toutes les wares, non modifiable ; nom
  obligatoire, espaces de bord retirés, 120 caractères maximum.
- Pas de race conceptrice (les logiciels ne sont pas liés à une race dans SPEC §1.9).
- `kind` : obligatoire, type de logiciel dans la liste fermée :
  | Valeur               | Libellé                  |
  |----------------------|--------------------------|
  | `docking_computer`   | Ordinateur d'amarrage    |
  | `flight_assist`      | Assistance de vol        |
  | `long_range_scanner` | Scanner longue portée    |
  | `object_scanner`     | Scanner d'objets         |
  | `targeting_computer` | Ordinateur de visée      |
  | `trading_computer`   | Ordinateur de commerce   |
- `mk` : obligatoire, entier ≥ 1.
- Un seul logiciel par couple (type, Mk) : un doublon est refusé (409, « Ce niveau existe déjà
  pour ce type de logiciel. »), à la création comme à la modification.
- Modifiables : nom, type, Mk.
- Liste triée par type puis Mk, 30 par page, filtrable par type.
- Section « Vendu par » (FLEET-012) sur la page de détail.
- Supprimer un logiciel accepté par au moins un modèle de vaisseau : refusé (règle ajoutée par
  FLEET-018). Ses liens de disponibilité disparaissent avec lui (SPEC §1.13).

Écran — `/logiciels`, conforme au modèle FLEET-006 avec page de détail :
- Colonnes : « Code », « Nom », « Type », « Mk » ; types affichés avec leur libellé français.
- Filtre « Type ».
- Libellés : « Nouveau logiciel », « Logiciel créé. », « Logiciel modifié. », « Logiciel supprimé. »,
  « Supprimer le logiciel « <nom> » ? », vide « Aucun logiciel pour le moment. », erreur
  « Impossible de charger les logiciels. ».
- Doublon (409) : « Ce niveau existe déjà pour ce type de logiciel. » affiché sur le formulaire.

## Permissions
- `ROLE_PERMISSION_SOFTWARE_READ` → `ROLE_USER`
- `ROLE_PERMISSION_SOFTWARE_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`)

## Critères d'acceptation
Scénario : création
  Quand un `ROLE_CATALOG_MANAGER` crée `software_scannerlongrangemk2` « Scanner longue portée Mk2 » :
    kind long_range_scanner, mk 2
  Alors la réponse est 201 et renvoie ces valeurs

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste, détail                        | anonyme     | 401     |
  | liste, détail                        | ROLE_USER   | 200     |
  | création, modification, suppression  | ROLE_USER   | 403     |
  | création, modification, suppression  | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |

Scénario : données invalides (422, violation sur le champ indiqué)
  | Donnée          | Champ |
  |-----------------|-------|
  | kind « radar »  | kind  |
  | kind absent     | kind  |
  | mk 0            | mk    |
  | nom vide        | name  |
  | code « Scanner »| code  |

Scénario : doublon type + Mk à la création
  Étant donné le logiciel long_range_scanner Mk2
  Quand je crée un autre logiciel long_range_scanner Mk2 avec un code différent
  Alors la réponse est 409 « Ce niveau existe déjà pour ce type de logiciel. »

Scénario : doublon type + Mk à la modification
  Étant donné les logiciels long_range_scanner Mk1 et long_range_scanner Mk2
  Quand je modifie le Mk1 pour lui donner le Mk 2
  Alors la réponse est 409 « Ce niveau existe déjà pour ce type de logiciel. » et le logiciel reste en Mk1

Scénario : même Mk pour deux types différents
  Étant donné le logiciel long_range_scanner Mk1
  Quand je crée le logiciel object_scanner Mk1
  Alors la réponse est 201

Scénario : code déjà utilisé par une ware
  Étant donné le modèle de vaisseau `ship_arg_l_destroyer_01_a`
  Quand je crée un logiciel avec ce code
  Alors la réponse est 409

Scénario : tri et filtre
  Étant donné trading_computer Mk1, long_range_scanner Mk2, long_range_scanner Mk1
  Quand je liste les logiciels
  Alors l'ordre est long_range_scanner Mk1, long_range_scanner Mk2, trading_computer Mk1
  Quand je filtre sur le type long_range_scanner
  Alors je reçois exactement les 2 scanners longue portée

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je crée, modifie puis supprime un logiciel depuis `/logiciels`
  Alors j'obtiens « Logiciel créé. », « Logiciel modifié. », « Logiciel supprimé. »
  Et la liste « Type » du formulaire propose exactement les 6 libellés de la table ci-dessus

Scénario : lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors `/logiciels` n'affiche aucun bouton d'écriture et `/logiciels/nouveau` affiche « Accès refusé »

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Logiciels acceptés par un modèle (FLEET-018).
- Installation sur un vaisseau configuré (plus tard).
- Prix (FLEET-023), recette (FLEET-022).
- Ajout de types de logiciels (après vérification dans le jeu, story d'évolution).
