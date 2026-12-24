# FLEET-009 — Modèles de vaisseaux : API

Statut : prête
Priorité : haute
Périmètre : back

## Contexte
SPEC §1.5 : fiche de catalogue d'un modèle de vaisseau (ex. « Behemoth Vanguard », destroyer
argon). MODEL §1 : tout ce qui se vend est une **ware** ; le modèle de vaisseau est le premier
sous-type de ware livré. Cette story pose donc aussi la notion commune de ware (code, nom, race
conceptrice), réutilisée par les équipements, mods, logiciels et matériaux.

Les emplacements (FLEET-011), la disponibilité (FLEET-012), les logiciels compatibles (FLEET-018),
les recettes (FLEET-022) et les prix (FLEET-023) sont traités à part.

## Récit
En tant qu'administrateur du référentiel, je veux créer et maintenir les fiches des modèles de
vaisseaux via l'API afin de constituer le catalogue des vaisseaux du jeu.

## Règles métier
Règles communes à toutes les wares :
- `code` : règles des codes du référentiel (obligatoire, minuscules, chiffres et `_`, 64 caractères
  maximum), **unique parmi toutes les wares** (un moteur et un vaisseau ne peuvent pas partager un
  code), non modifiable. Exemple : `ship_arg_l_destroyer_01_a`.
- `name` : obligatoire, espaces de début et fin retirés, 120 caractères maximum.

Champs du modèle de vaisseau :

| Champ                | Obligatoire | Règle                                                        |
|----------------------|-------------|--------------------------------------------------------------|
| `race`               | oui         | race existante (race conceptrice)                            |
| `size`               | oui         | `S`, `M`, `L` ou `XL` (`XS` refusé)                          |
| `role`               | oui         | rôle de vaisseau existant (FLEET-008)                        |
| `variant`            | non         | libellé libre (Vanguard, Sentinel, Raider…), 60 caractères maximum, vide = absent |
| `mk`                 | oui         | entier ≥ 1                                                   |
| `hull`               | oui         | entier > 0 (points de coque)                                 |
| `mass`               | oui         | nombre décimal > 0                                           |
| `crewCapacity`       | oui         | entier ≥ 0                                                   |
| `cargoVolume`        | oui         | entier ≥ 0                                                   |
| `cargoType`          | selon volume | `container`, `solid` ou `liquid` ; obligatoire si `cargoVolume` > 0, interdit (absent) si `cargoVolume` = 0 |
| `docksS`             | oui         | entier ≥ 0 (quais pour vaisseaux S)                          |
| `docksM`             | oui         | entier ≥ 0 (quais pour vaisseaux M)                          |
| `hangarCapacity`     | oui         | entier ≥ 0 (vaisseaux en hangar)                             |
| `missileCapacity`    | oui         | entier ≥ 0                                                   |
| `droneCapacity`      | oui         | entier ≥ 0                                                   |
| `deployableCapacity` | oui         | entier ≥ 0 (satellites, mines…)                              |

- Tous les champs sauf `code` sont modifiables.
- Liste triée par code croissant, 30 par page, filtrable par race, taille et rôle (filtres
  cumulables).
- La lecture renvoie la race et le rôle avec leur `id`, `code` et `name`.
- Suppression d'un modèle : autorisée ; ses emplacements, liens de disponibilité et logiciels
  compatibles disparaissent avec lui (règles détaillées dans les stories concernées).
- **Suppression d'une race ou d'un rôle utilisé par un modèle** : refusée (409), messages
  « Cette race est utilisée par au moins un élément du catalogue. » et
  « Ce rôle est utilisé par au moins un modèle de vaisseau. » (décision SPEC §1.13).
- Aucun contrôle de cohérence entre rôle et taille (décision SPEC §1.4) : un rôle `destroyer`
  en taille `S` est accepté.

## Permissions
- `ROLE_PERMISSION_SHIP_MODEL_READ` → `ROLE_USER`
- `ROLE_PERMISSION_SHIP_MODEL_WRITE` → `ROLE_CATALOG_MANAGER` (créé par FLEET-026, hérité par `ROLE_ADMIN`)

## Critères d'acceptation
Scénario : création complète
  Étant donné la race `argon` et le rôle `destroyer`
  Quand un `ROLE_CATALOG_MANAGER` crée le modèle `ship_arg_l_destroyer_01_a` « Behemoth Vanguard » :
    race argon, size L, role destroyer, variant « Vanguard », mk 1, hull 95000, mass 250.5,
    crewCapacity 41, cargoVolume 3800, cargoType container, docksS 4, docksM 1, hangarCapacity 20,
    missileCapacity 120, droneCapacity 20, deployableCapacity 40
  Alors la réponse est 201 et renvoie toutes ces valeurs, avec la race et le rôle (id, code, name)

Scénario : sans soute
  Quand je crée un modèle avec `cargoVolume` 0 et sans `cargoType`
  Alors la réponse est 201 et `cargoType` est absent ou nul

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste, détail                        | anonyme     | 401     |
  | liste, détail                        | ROLE_USER   | 200     |
  | création, modification, suppression  | ROLE_USER   | 403     |
  | création, modification, suppression  | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |
  | création, modification, suppression  | ROLE_ADMIN  | 201 / 200 / 204 |

Scénario : données invalides (422, violation sur le champ indiqué)
  | Donnée                                      | Champ          |
  |---------------------------------------------|----------------|
  | code « Behemoth »                           | code           |
  | nom vide                                    | name           |
  | race absente ou inexistante                 | race           |
  | rôle absent ou inexistant                   | role           |
  | size « XS » ou « XXL »                      | size           |
  | mk 0                                        | mk             |
  | hull 0                                      | hull           |
  | mass 0 ou négative                          | mass           |
  | crewCapacity -1                             | crewCapacity   |
  | docksS -1 (idem pour chaque capacité)       | docksS         |
  | variant de 61 caractères                    | variant        |
  | cargoVolume 3800 sans cargoType             | cargoType      |
  | cargoVolume 0 avec cargoType container      | cargoType      |
  | cargoType « gas »                           | cargoType      |

Scénario : code unique parmi les wares
  Étant donné un modèle `ship_arg_l_destroyer_01_a`
  Quand je crée un autre modèle avec le même code
  Alors la réponse est 409

Scénario : modification
  Quand un `ROLE_CATALOG_MANAGER` modifie `hull` à 96000 et `variant` à « Sentinel »
  Alors la réponse est 200, les deux valeurs sont mises à jour, le code est inchangé

Scénario : filtres cumulables
  Étant donné 2 modèles argon L destroyer, 1 modèle argon S chasseur léger, 1 modèle teladi L destroyer
  Quand je liste les modèles filtrés sur race argon et taille L
  Alors je reçois exactement les 2 modèles argon L destroyer

Scénario : suppression
  Quand un `ROLE_CATALOG_MANAGER` supprime un modèle
  Alors la réponse est 204 et sa lecture renvoie ensuite 404

Scénario : pas de contrôle rôle / taille
  Étant donné le rôle `destroyer`
  Quand un `ROLE_CATALOG_MANAGER` crée un modèle de taille S et de rôle destroyer (autres champs valides)
  Alors la réponse est 201

Scénario : race ou rôle utilisé
  Étant donné un modèle de race argon et de rôle destroyer, et aucune faction argon
  Quand un `ROLE_CATALOG_MANAGER` supprime la race argon
  Alors la réponse est 409 « Cette race est utilisée par au moins un élément du catalogue. »
  Quand il supprime le rôle destroyer
  Alors la réponse est 409 « Ce rôle est utilisé par au moins un modèle de vaisseau. »

Scénario : identifiant inconnu
  Quand je lis, modifie ou supprime un modèle d'identifiant inconnu
  Alors la réponse est 404

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Écran (FLEET-010).
- Emplacements, disponibilité, logiciels compatibles, recette, prix.
- Indexation et recherche Elasticsearch.
- Contrôle de cohérence rôle / taille.
- Inertie détaillée (seule la masse est gérée), drag, vitesses.
