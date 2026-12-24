# FLEET-007 — Factions (API et écran)

Statut : prête
Priorité : haute
Périmètre : back + front

## Contexte
SPEC §1.2 : une faction est l'organisation politique qui produit et vend (Fédération Argon,
République d'Antigone, Compagnie Teladi, Ministère des Finances, Godrealm des Paranid, Ordre Sacré,
pirates…). Une faction appartient à une race ; une race peut avoir plusieurs factions.
Les factions servent ensuite à la disponibilité par faction (FLEET-012).

## Récit
En tant qu'administrateur du référentiel, je veux gérer les factions et leur race afin de pouvoir
indiquer ensuite quelles factions vendent quels éléments.

## Règles métier
- Champs : `code` (règles des codes du référentiel : obligatoire, minuscules, chiffres et `_`,
  64 caractères maximum, unique parmi les factions, non modifiable), `name` (obligatoire, espaces
  de début et fin retirés, 120 caractères maximum), `race` (obligatoire, race existante).
- Modifiables : `name` et `race`. Le `code` ne l'est pas.
- Liste triée par code croissant, 30 par page, filtrable par race.
- Une faction est lue avec sa race (code et nom de la race visibles sans requête supplémentaire
  côté écran).
- **Suppression d'une race utilisée** : une race à laquelle appartient au moins une faction ne peut
  pas être supprimée (409, message « Cette race est utilisée par au moins une faction. »).
  Pas de suppression en cascade (décision SPEC §1.13).
- Suppression d'une faction : autorisée tant qu'elle ne vend aucun élément (la règle de refus sera
  ajoutée par FLEET-012).

Écran — `/factions`, conforme au modèle d'écran FLEET-006, avec en plus :
- Colonnes « Code », « Nom », « Race » (nom de la race).
- Filtre « Race » au-dessus de la liste (liste déroulante, option « Toutes les races »).
- Champ « Race » dans les formulaires : liste déroulante des races triées par nom, obligatoire
  (« La race est obligatoire. »).
- Libellés : « Nouvelle faction », « Faction créée. », « Faction modifiée. », « Faction supprimée. »,
  « Supprimer la faction « <nom> » ? », vide « Aucune faction pour le moment. », erreur
  « Impossible de charger les factions. ».

## Permissions
- `ROLE_PERMISSION_FACTION_READ` → `ROLE_USER`
- `ROLE_PERMISSION_FACTION_WRITE` → `ROLE_CATALOG_MANAGER` (créé par FLEET-026, hérité par `ROLE_ADMIN`)

## Critères d'acceptation
API :

Scénario : création
  Étant donné la race `argon`
  Quand un `ROLE_CATALOG_MANAGER` crée la faction `argon_federation` « Fédération Argon » de race `argon`
  Alors la réponse est 201 et contient `id`, `code`, `name` et la race (`id`, `code`, `name`)

Scénario : droits
  | Requête                       | Utilisateur | Attendu |
  |-------------------------------|-------------|---------|
  | liste, détail                 | anonyme     | 401     |
  | liste, détail                 | ROLE_USER   | 200     |
  | création, modification, suppression | ROLE_USER | 403 |
  | création, modification, suppression | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |
  | création, modification, suppression | ROLE_ADMIN | 201 / 200 / 204 |

Scénario : données invalides (réponse 422, violation sur le champ indiqué)
  | Donnée                         | Champ |
  |--------------------------------|-------|
  | code « Argon Federation »      | code  |
  | code de 65 caractères          | code  |
  | nom vide ou composé d'espaces  | name  |
  | nom de 121 caractères          | name  |
  | race absente                   | race  |
  | race inexistante               | race  |

Scénario : code déjà utilisé
  Étant donné la faction `argon_federation`
  Quand je crée une faction avec le code `argon_federation`
  Alors la réponse est 409

Scénario : modification
  Quand un `ROLE_CATALOG_MANAGER` change le nom en « Fédération » et la race en `paranid`
  Alors la réponse est 200, le code est inchangé, le nom et la race sont mis à jour

Scénario : le code n'est pas modifiable
  Quand une modification envoie un `code` différent
  Alors le code de la faction reste inchangé

Scénario : filtre par race
  Étant donné 2 factions argon et 1 faction teladi
  Quand je liste les factions filtrées sur la race argon
  Alors je reçois exactement les 2 factions argon

Scénario : suppression d'une race utilisée
  Étant donné la faction `argon_federation` de race `argon`
  Quand un `ROLE_CATALOG_MANAGER` supprime la race `argon`
  Alors la réponse est 409 avec le message « Cette race est utilisée par au moins une faction. »
  Et la race existe toujours

Scénario : faction inexistante
  Quand je lis, modifie ou supprime une faction d'identifiant inconnu
  Alors la réponse est 404

Écran :

Scénario : liste et filtre
  Étant donné les factions `argon_federation` (Argon), `antigone_republic` (Argon), `teladi_company` (Teladi)
  Quand j'ouvre `/factions` puis choisis la race « Teladi » dans le filtre
  Alors seule la ligne `teladi_company` est affichée

Scénario : création depuis l'écran
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je crée la faction `holy_order` « Ordre Sacré » de race « Paranid »
  Alors je vois « Faction créée. » et la ligne avec la race « Paranid »

Scénario : race obligatoire dans le formulaire
  Quand j'enregistre le formulaire sans choisir de race
  Alors je vois « La race est obligatoire. » et aucune requête n'est envoyée

Scénario : lecture seule
  Étant donné que je suis `ROLE_USER`
  Quand j'ouvre `/factions`
  Alors je ne vois ni « Nouvelle faction », ni « Modifier », ni « Supprimer »

Scénario : suppression d'une race utilisée depuis l'écran des races
  Étant donné la faction `argon_federation` de race Argon
  Quand je supprime la race « Argon » sur `/races`
  Alors je vois « Cette race est utilisée par au moins une faction. » et la race reste dans la liste

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Relations diplomatiques entre factions.
- Factions des extensions (Split, Terran, Boron…).
- Saisie initiale des données du jeu (faite via l'écran ou l'API par l'utilisateur).
