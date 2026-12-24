# FLEET-013 — Moteurs (API et écran)

Statut : prête
Priorité : moyenne
Périmètre : back + front

## Contexte
SPEC §1.7 : catalogue commun d'équipements, montables sur plusieurs modèles dès que le type et la
taille de l'emplacement correspondent. Caractéristiques communes : nom, type, taille, race, niveau
(Mk1/2/3). MODEL : `equipment` hérite de `ware`, `engine` hérite de `equipment`.
Premier type d'équipement livré : cette story pose aussi les **règles communes aux équipements**,
reprises par FLEET-014 (boucliers), FLEET-015 (propulseurs) et FLEET-016 (armes).

## Récit
En tant qu'administrateur du référentiel, je veux gérer le catalogue des moteurs afin de pouvoir
décrire l'équipement de propulsion disponible dans le jeu.

## Règles métier
Règles communes aux équipements :
- Règles communes des wares (FLEET-009) : `code` unique parmi toutes les wares, non modifiable ;
  `name` obligatoire, 120 caractères maximum.
- `race` : obligatoire, race existante (race conceptrice).
- `size` : obligatoire, `S`, `M`, `L` ou `XL`.
- `mk` : obligatoire, entier de 1 à 3.
- Tous les champs sauf `code` sont modifiables.
- Liste triée par code, 30 par page, filtrable par race, taille et Mk.
- Section « Vendu par » (FLEET-012) sur la page de détail de chaque équipement.
- Supprimer un équipement : autorisé ; ses liens de disponibilité disparaissent avec lui
  (SPEC §1.13).
- Caractéristiques : on démarre avec les colonnes de MODEL.md (décision SPEC §1.7) ; toute
  caractéristique supplémentaire fera l'objet d'une story d'évolution.

Champs propres au moteur :
| Champ          | Obligatoire | Règle                                             |
|----------------|-------------|---------------------------------------------------|
| `specialty`    | oui         | `combat`, `travel` ou `allround` (Combat, Voyage, Polyvalent) |
| `thrust`       | oui         | nombre décimal > 0 (poussée)                      |
| `travelThrust` | oui         | nombre décimal ≥ 0 (poussée en mode voyage)       |

Écran — `/moteurs`, conforme au modèle FLEET-006 avec une page de détail comme FLEET-010 :
- Colonnes : « Code », « Nom », « Race », « Taille », « Mk », « Spécialité ».
- Filtres : Race, Taille, Mk, Spécialité.
- Libellés : « Nouveau moteur », « Moteur créé. », « Moteur modifié. », « Moteur supprimé. »,
  « Supprimer le moteur « <nom> » ? », vide « Aucun moteur pour le moment. », erreur
  « Impossible de charger les moteurs. ».

## Permissions
Une permission commune à tous les équipements (exemple de SPEC §4) :
- `ROLE_PERMISSION_EQUIPMENT_READ` → `ROLE_USER`
- `ROLE_PERMISSION_EQUIPMENT_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`)

## Critères d'acceptation
Scénario : création
  Étant donné la race `argon`
  Quand un `ROLE_CATALOG_MANAGER` crée le moteur `engine_arg_m_allround_01_mk1` « Moteur polyvalent M Mk1 » :
    race argon, size M, mk 1, specialty allround, thrust 1500, travelThrust 9000
  Alors la réponse est 201 et renvoie ces valeurs avec la race (id, code, name)

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste, détail                        | anonyme     | 401     |
  | liste, détail                        | ROLE_USER   | 200     |
  | création, modification, suppression  | ROLE_USER   | 403     |
  | création, modification, suppression  | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |

Scénario : données invalides (422, violation sur le champ indiqué)
  | Donnée                         | Champ        |
  |--------------------------------|--------------|
  | race absente ou inexistante    | race         |
  | size « XS »                    | size         |
  | mk 0 ou 4                      | mk           |
  | specialty « boost »            | specialty    |
  | thrust 0                       | thrust       |
  | travelThrust -1                | travelThrust |

Scénario : code partagé avec une autre ware
  Étant donné le modèle de vaisseau `ship_arg_l_destroyer_01_a`
  Quand je crée un moteur avec ce code
  Alors la réponse est 409

Scénario : filtres
  Étant donné 2 moteurs M Mk1, 1 moteur M Mk2, 1 moteur S Mk1
  Quand je filtre sur taille M et Mk 1
  Alors je reçois exactement les 2 moteurs M Mk1

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je crée, modifie puis supprime un moteur depuis `/moteurs`
  Alors j'obtiens « Moteur créé. », « Moteur modifié. », « Moteur supprimé. »
  Et la page de détail affiche la spécialité en français et la section « Vendu par »

Scénario : lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors `/moteurs` n'affiche aucun bouton d'écriture et `/moteurs/nouveau` affiche « Accès refusé »

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Compatibilité moteur / emplacement (configuration par l'acheteur, plus tard).
- Mods de moteur (FLEET-019).
- Prix (FLEET-023), recette (FLEET-022).
- Caractéristiques au-delà de MODEL.md (accélération en voyage, temps de charge du mode voyage,
  poussée arrière…) : story d'évolution si besoin.
