# FLEET-011 — Emplacements d'un modèle de vaisseau (API et écran)

Statut : prête
Priorité : haute
Périmètre : back + front

## Contexte
SPEC §1.6 : un emplacement (slot) est un point de montage d'un équipement sur un modèle de
vaisseau, avec un type, une taille, une position (simple libellé) et un groupe facultatif
(tourelles et boucliers des vaisseaux L et XL). Un emplacement reçoit un seul équipement ; la
compatibilité équipement / emplacement servira à la configuration par l'acheteur (plus tard).
MODEL : table `ship_slot` rattachée au modèle.

## Récit
En tant qu'administrateur du référentiel, je veux décrire les emplacements d'équipement de chaque
modèle de vaisseau afin que le catalogue indique ce qui peut y être monté.

## Règles métier
- Un emplacement appartient à un seul modèle de vaisseau ; il n'existe pas sans lui.
- Champs :
  | Champ      | Obligatoire | Règle                                                        |
  |------------|-------------|--------------------------------------------------------------|
  | `code`     | oui         | règles des codes du référentiel ; unique **au sein du modèle** (deux modèles peuvent avoir un emplacement `engine_01`) ; non modifiable |
  | `slotType` | oui         | `engine`, `shield`, `thruster`, `weapon` (arme fixe) ou `turret` |
  | `size`     | oui         | `S`, `M`, `L` ou `XL`, indépendante de la taille du vaisseau (un vaisseau L peut avoir des tourelles M) |
  | `position` | oui         | libellé libre (avant, arrière, dessus, dessous, bâbord, tribord…), 60 caractères maximum |
  | `groupName`| non         | libellé libre (« tourelles avant »…), 60 caractères maximum, vide = absent |
- Le groupe est accepté quelle que soit la taille du vaisseau (pas de contrôle).
- Modifiables : type, taille, position, groupe.
- Emplacements d'un modèle listés par type puis par code.
- Supprimer un modèle supprime ses emplacements.

Écran : section « Emplacements » de la page de détail d'un modèle (FLEET-010) :
- Tableau « Code », « Type », « Taille », « Position », « Groupe », trié par type puis code.
- Types affichés en français : Moteur, Bouclier, Propulseur, Arme fixe, Tourelle.
- Résumé au-dessus du tableau : nombre d'emplacements par type (ex. « 2 Moteur · 4 Tourelle »).
- Vide : « Aucun emplacement défini. »
- Avec la permission d'écriture : « Ajouter un emplacement », et « Modifier » / « Supprimer » par
  ligne (formulaire dans une boîte de dialogue). Notifications « Emplacement ajouté. »,
  « Emplacement modifié. », « Emplacement supprimé. ». Confirmation « Supprimer l'emplacement « <code> » ? ».

## Permissions
Les emplacements font partie de la fiche du modèle :
- lecture : `ROLE_PERMISSION_SHIP_MODEL_READ` ;
- écriture : `ROLE_PERMISSION_SHIP_MODEL_WRITE` (`ROLE_CATALOG_MANAGER`, hérité par `ROLE_ADMIN`).

## Critères d'acceptation
Scénario : ajout d'un emplacement
  Étant donné le modèle Behemoth Vanguard
  Quand un `ROLE_CATALOG_MANAGER` ajoute l'emplacement `turret_01` de type turret, taille M, position « dessus », groupe « tourelles avant »
  Alors la réponse est 201 et l'emplacement apparaît dans la liste des emplacements du modèle

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste des emplacements d'un modèle   | anonyme     | 401     |
  | liste des emplacements d'un modèle   | ROLE_USER   | 200     |
  | ajout, modification, suppression     | ROLE_USER   | 403     |
  | ajout, modification, suppression     | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |

Scénario : données invalides (422, violation sur le champ indiqué)
  | Donnée                    | Champ      |
  |---------------------------|------------|
  | code « Turret 1 »         | code       |
  | slotType « missile »      | slotType   |
  | size « XS »               | size       |
  | position vide             | position   |
  | position de 61 caractères | position   |
  | groupName de 61 caractères| groupName  |

Scénario : code unique dans le modèle
  Étant donné l'emplacement `engine_01` sur le modèle A
  Quand j'ajoute `engine_01` sur le modèle A
  Alors la réponse est 409
  Quand j'ajoute `engine_01` sur le modèle B
  Alors la réponse est 201

Scénario : modèle inexistant
  Quand j'ajoute un emplacement à un modèle d'identifiant inconnu
  Alors la réponse est 404

Scénario : modification
  Quand un `ROLE_CATALOG_MANAGER` passe la taille de `turret_01` de M à L et vide son groupe
  Alors la réponse est 200, la taille vaut L, le groupe est absent, le code est inchangé

Scénario : suppression en cascade
  Étant donné un modèle avec 3 emplacements
  Quand le modèle est supprimé
  Alors ses 3 emplacements n'existent plus (404 en lecture)

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER` sur le détail du Behemoth Vanguard sans emplacement
  Alors je vois « Aucun emplacement défini. »
  Quand j'ajoute 2 emplacements moteur et 1 tourelle
  Alors je vois « Emplacement ajouté. » à chaque fois, 3 lignes, et le résumé « 2 Moteur · 1 Tourelle »

Scénario : écran en lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors la section Emplacements n'affiche ni « Ajouter un emplacement », ni « Modifier », ni « Supprimer »

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Équipement monté par défaut sur un emplacement.
- Contrôle de compatibilité équipement / emplacement (configuration par l'acheteur, plus tard).
- Coordonnées 3D de la position.
- Gestion des groupes comme entité (simple libellé).
