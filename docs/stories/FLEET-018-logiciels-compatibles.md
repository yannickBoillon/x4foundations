# FLEET-018 — Logiciels acceptés par un modèle de vaisseau (API et écran)

Statut : prête
Priorité : moyenne
Périmètre : back + front

## Contexte
SPEC §1.9 : un modèle de vaisseau indique quels logiciels il peut recevoir. MODEL : liaison
`ship_model_software` entre un modèle et un logiciel **à un niveau donné** (ex. le modèle accepte
« Scanner longue portée Mk1 » et « Mk2 »). La règle « un seul niveau par logiciel installé »
concerne les vaisseaux configurés (plus tard), pas cette story.

## Récit
En tant qu'administrateur du référentiel, je veux indiquer les logiciels qu'un modèle de vaisseau
peut recevoir afin de préparer la configuration des vaisseaux par les acheteurs.

## Règles métier
- Pour un modèle de vaisseau : consulter, ajouter, retirer un logiciel accepté.
- Un modèle peut n'accepter aucun logiciel.
- Un même logiciel ne peut être ajouté qu'une fois à un modèle (409, « Ce logiciel est déjà
  accepté par ce modèle. »).
- Retirer un logiciel non accepté : 404.
- Supprimer un modèle supprime ses liens vers les logiciels.
- **Supprimer un logiciel accepté par au moins un modèle** : refusé (409, « Ce logiciel est
  accepté par au moins un modèle de vaisseau. »). Décision SPEC §1.13.
- Logiciels acceptés listés par type puis Mk.

Écran : section « Logiciels acceptés » sur la page de détail d'un modèle de vaisseau (FLEET-010) :
- Liste « Nom », « Type », « Mk » ; vide « Aucun logiciel accepté. ».
- Avec la permission d'écriture : liste déroulante des logiciels pas encore acceptés + « Ajouter »,
  et « Retirer » sur chaque ligne. Notifications « Logiciel ajouté. », « Logiciel retiré. ».

## Permissions
Les logiciels acceptés font partie de la fiche du modèle :
- lecture : `ROLE_PERMISSION_SHIP_MODEL_READ` ;
- écriture : `ROLE_PERMISSION_SHIP_MODEL_WRITE` (`ROLE_CATALOG_MANAGER`, hérité par `ROLE_ADMIN`).
Proposer un logiciel dans la liste déroulante demande aussi `ROLE_PERMISSION_SOFTWARE_READ`.

## Critères d'acceptation
Scénario : ajout
  Étant donné le modèle Behemoth Vanguard et le logiciel « Scanner longue portée Mk2 »
  Quand un `ROLE_CATALOG_MANAGER` l'ajoute aux logiciels acceptés du modèle
  Alors la réponse est 201 et la liste des logiciels acceptés le contient

Scénario : droits
  | Requête                          | Utilisateur | Attendu |
  |----------------------------------|-------------|---------|
  | logiciels acceptés d'un modèle   | anonyme     | 401     |
  | logiciels acceptés d'un modèle   | ROLE_USER   | 200     |
  | ajout, retrait                   | ROLE_USER   | 403     |
  | ajout, retrait                   | ROLE_CATALOG_MANAGER | 201 / 204 |

Scénario : doublon
  Quand j'ajoute deux fois le même logiciel au même modèle
  Alors la seconde réponse est 409 « Ce logiciel est déjà accepté par ce modèle. »

Scénario : références invalides
  | Cas                                  | Attendu                        |
  |--------------------------------------|--------------------------------|
  | logiciel absent ou inexistant        | 422, violation sur `software`  |
  | modèle inexistant                    | 404                            |
  | retrait d'un logiciel non accepté    | 404                            |

Scénario : plusieurs niveaux du même logiciel
  Quand j'ajoute « Scanner longue portée Mk1 » puis « Scanner longue portée Mk2 » au même modèle
  Alors les deux ajouts réussissent (201)

Scénario : suppression d'un logiciel utilisé
  Étant donné « Scanner longue portée Mk2 » accepté par un modèle
  Quand un `ROLE_CATALOG_MANAGER` supprime ce logiciel
  Alors la réponse est 409 « Ce logiciel est accepté par au moins un modèle de vaisseau. »

Scénario : retrait
  Quand un `ROLE_CATALOG_MANAGER` retire le logiciel du modèle
  Alors la réponse est 204 et le logiciel peut ensuite être supprimé (204)

Scénario : écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER` sur le détail d'un modèle sans logiciel
  Alors je vois « Aucun logiciel accepté. »
  Quand j'ajoute « Scanner longue portée Mk2 »
  Alors je vois « Logiciel ajouté. » et il n'est plus proposé dans la liste déroulante
  Et en `ROLE_USER` la section n'affiche ni liste déroulante, ni « Ajouter », ni « Retirer »

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Logiciels préinstallés par défaut sur un modèle.
- Règle « un seul niveau installé » (vaisseau configuré, plus tard).
