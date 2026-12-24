# FLEET-016 — Armes fixes et tourelles (API et écran)

Statut : prête
Priorité : moyenne
Périmètre : back + front

## Contexte
SPEC §1.7 : l'arme fixe tire dans l'axe du vaisseau, la tourelle pivote ; mêmes caractéristiques
(dégâts, cadence, portée, chauffe). Le lanceur de missiles existe en arme fixe et en tourelle.
MODEL : une seule table `weapon` avec un montage (`fixed` / `turret`) et une famille (`kind`).
Règle de compatibilité future : un emplacement `weapon` accepte une arme `fixed`, un emplacement
`turret` une arme `turret`, de même taille. Reprend les règles communes aux équipements de FLEET-013.

Décisions SPEC §1.7 : colonnes de MODEL.md retenues pour démarrer (ex-question n° 6) ; familles
d'armes en liste fermée (ex-question n° 8), à vérifier dans le jeu (SPEC §8, Q15).

## Récit
En tant que gestionnaire du référentiel, je veux gérer le catalogue des armes fixes et des
tourelles afin de décrire l'armement disponible pour les vaisseaux.

## Règles métier
- Règles communes aux équipements (FLEET-013) : code unique parmi toutes les wares, nom, race
  obligatoire, taille S/M/L/XL, Mk 1 à 3, filtres race / taille / Mk, section « Vendu par ».
- Champs propres :
  | Champ      | Obligatoire | Règle                                              |
  |------------|-------------|----------------------------------------------------|
  | `mounting` | oui         | `fixed` (Arme fixe) ou `turret` (Tourelle)         |
  | `kind`     | oui         | famille d'arme, liste fermée ci-dessous            |
  | `damage`   | oui         | nombre décimal ≥ 0                                 |
  | `fireRate` | oui         | nombre décimal > 0 (tirs par seconde)              |
  | `range`    | oui         | nombre décimal > 0 (mètres)                        |
  | `heat`     | oui         | nombre décimal ≥ 0 (chauffe par tir)               |
- Familles d'armes (`kind`) et libellés français :
  | Valeur             | Libellé              |
  |--------------------|----------------------|
  | `pulse_laser`      | Laser à impulsions   |
  | `beam_emitter`     | Émetteur de rayon    |
  | `mortar`           | Mortier              |
  | `bolt_repeater`    | Répéteur             |
  | `plasma_cannon`    | Canon à plasma       |
  | `shard_battery`    | Canon à éclats       |
  | `flak`             | Flak                 |
  | `missile_launcher` | Lanceur de missiles  |
- Toute famille est acceptée avec les deux montages (pas de contrôle famille / montage).
- Liste filtrable en plus par montage et par famille.

Écran — `/armes`, titre « Armes et tourelles », conforme au modèle FLEET-006 avec page de détail :
- Colonnes : « Code », « Nom », « Race », « Taille », « Mk », « Montage », « Famille ».
- Filtres : Race, Taille, Mk, Montage, Famille.
- Montage et famille affichés avec leur libellé français.
- Libellés : « Nouvelle arme », « Arme créée. », « Arme modifiée. », « Arme supprimée. »,
  « Supprimer l'arme « <nom> » ? », vide « Aucune arme pour le moment. », erreur
  « Impossible de charger les armes. ».

## Permissions
- `ROLE_PERMISSION_EQUIPMENT_READ` → `ROLE_USER`
- `ROLE_PERMISSION_EQUIPMENT_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`)
(permissions posées par FLEET-013)

## Critères d'acceptation
Scénario : création d'une tourelle
  Quand un `ROLE_CATALOG_MANAGER` crée `turret_arg_m_laser_01_mk1` « Tourelle laser M Mk1 » :
    race argon, size M, mk 1, mounting turret, kind pulse_laser, damage 150,
    fireRate 4, range 3000, heat 2
  Alors la réponse est 201 et renvoie ces valeurs avec la race (id, code, name)

Scénario : lanceur de missiles dans les deux montages
  Quand je crée une arme `missile_launcher` en montage fixed, puis une autre en montage turret
  Alors les deux réponses sont 201

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste, détail                        | anonyme     | 401     |
  | liste, détail                        | ROLE_USER   | 200     |
  | création, modification, suppression  | ROLE_USER   | 403     |
  | création, modification, suppression  | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |

Scénario : données invalides (422, violation sur le champ indiqué)
  | Donnée                 | Champ    |
  |------------------------|----------|
  | mounting « pivot »     | mounting |
  | kind « railgun »       | kind     |
  | kind absent            | kind     |
  | fireRate 0             | fireRate |
  | range 0                | range    |
  | damage -1              | damage   |
  | heat -1                | heat     |
  | mk 4                   | mk       |

Scénario : code déjà utilisé par une ware
  Étant donné le moteur `engine_arg_m_allround_01_mk1`
  Quand je crée une arme avec ce code
  Alors la réponse est 409

Scénario : filtre par montage
  Étant donné 2 tourelles et 3 armes fixes
  Quand je filtre sur montage turret
  Alors je reçois exactement les 2 tourelles

Scénario : filtre par famille
  Étant donné 2 armes `pulse_laser` et 1 arme `flak`
  Quand je filtre sur famille flak
  Alors je reçois exactement l'arme flak

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je crée, modifie puis supprime une arme depuis `/armes`
  Alors j'obtiens « Arme créée. », « Arme modifiée. », « Arme supprimée. »
  Et le montage s'affiche « Arme fixe » ou « Tourelle »
  Et la liste « Famille » du formulaire propose exactement les 8 libellés de la table ci-dessus

Scénario : lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors `/armes` n'affiche aucun bouton d'écriture et `/armes/nouveau` affiche « Accès refusé »

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Missiles eux-mêmes (consommables, SPEC §1.10, plus tard).
- Caractéristiques au-delà de MODEL.md (vitesse des projectiles, dégâts coque / bouclier
  distincts, munitions des lanceurs) : story d'évolution si besoin.
- Ajout de familles d'armes (après vérification dans le jeu, story d'évolution).
- Mods d'arme, prix, recette.
