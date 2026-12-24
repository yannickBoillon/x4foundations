# FLEET-006 — Écran d'administration des races

Statut : prête
Priorité : haute
Périmètre : front

## Contexte
L'API Races existe (`/api/races`, recettée par FLEET-001) mais n'a pas d'écran. C'est le premier
écran métier : il **sert de modèle** à tous les écrans de référentiel suivants (liste paginée,
création, modification, suppression, contrôle des permissions, états). Les autres stories y font
référence sous le nom « modèle d'écran FLEET-006 ».

Rappel des règles de l'API : `code` obligatoire, minuscules, chiffres et `_` (ex.
`argon_federation`), 64 caractères maximum, unique, **non modifiable** ; `name` obligatoire,
120 caractères maximum, seul champ modifiable. Liste triée par code croissant, 30 éléments par page.

## Récit
En tant qu'administrateur du référentiel, je veux consulter, créer, renommer et supprimer les races
depuis le back-office afin de tenir le référentiel à jour sans passer par l'API à la main.
En tant qu'utilisateur connecté sans droit d'écriture, je veux consulter les races en lecture seule.

## Règles métier (modèle d'écran)
Liste — `/races`, titre « Races » :
- Colonnes « Code » et « Nom », triées par code croissant (ordre de l'API).
- Pagination de l'API (30 par page) avec les composants de FLEET-005.
- État vide : « Aucune race pour le moment. » ; erreur : « Impossible de charger les races. » + « Réessayer ».
- Avec la permission d'écriture : bouton « Nouvelle race » et, sur chaque ligne, actions
  « Modifier » et « Supprimer ». Sans cette permission, ces boutons ne sont pas affichés.

Création — `/races/nouvelle`, titre « Nouvelle race » :
- Champs « Code » et « Nom », boutons « Enregistrer » et « Annuler ».
- Validation dans le formulaire avant envoi, avec les mêmes règles que l'API :
  - code vide : « Le code est obligatoire. »
  - code au mauvais format : « Minuscules, chiffres et « _ » uniquement (ex. argon_federation). »
  - code de plus de 64 caractères : « 64 caractères maximum. »
  - nom vide : « Le nom est obligatoire. »
  - nom de plus de 120 caractères : « 120 caractères maximum. »
- Code déjà utilisé (409) : « Ce code est déjà utilisé. » sous le champ Code.
- Succès : retour à la liste et notification « Race créée. »
- « Annuler » revient à la liste sans rien enregistrer.

Modification — `/races/{id}/modifier`, titre « Modifier la race <nom> » :
- Code affiché en lecture seule ; seul le nom est modifiable.
- Succès : retour à la liste et notification « Race modifiée. »
- Race inexistante (404) : « Cette race n'existe pas ou a été supprimée. » avec un lien vers la liste.

Suppression :
- Confirmation « Supprimer la race « <nom> » ? ».
- Succès : la ligne disparaît de la liste et notification « Race supprimée. »
- Refus de l'API (409, race encore utilisée, voir FLEET-007) : message renvoyé par l'API, affiché
  sans quitter la liste.

Accès :
- `/races/nouvelle` et `/races/{id}/modifier` sans la permission d'écriture : page « Accès refusé ».

## Permissions
- `ROLE_PERMISSION_RACE_READ` (existante, `ROLE_USER`) : menu « Races », liste.
- `ROLE_PERMISSION_RACE_WRITE` (existante, `ROLE_CATALOG_MANAGER` depuis FLEET-026, héritée par
  `ROLE_ADMIN`) : création, modification, suppression. Les scénarios ci-dessous en `ROLE_ADMIN`
  doivent aussi passer en `ROLE_CATALOG_MANAGER`.

## Critères d'acceptation
Scénario : liste des races
  Étant donné les races `teladi` « Teladi », `argon` « Argon », `paranid` « Paranid »
  Et que je suis connecté en `ROLE_USER`
  Quand j'ouvre `/races`
  Alors je vois 3 lignes dans l'ordre argon, paranid, teladi
  Et je ne vois ni « Nouvelle race », ni « Modifier », ni « Supprimer »

Scénario : liste vide
  Étant donné aucune race
  Quand j'ouvre `/races`
  Alors je vois « Aucune race pour le moment. »

Scénario : erreur de chargement
  Étant donné que l'API répond 500 sur la liste
  Quand j'ouvre `/races`
  Alors je vois « Impossible de charger les races. » et un bouton « Réessayer »

Scénario : pagination
  Étant donné 31 races
  Quand j'ouvre `/races`
  Alors je vois 30 lignes et « Page 1 sur 2 »
  Et un clic sur « Suivant » affiche 1 ligne et « Page 2 sur 2 »

Scénario : création
  Étant donné que je suis connecté en `ROLE_ADMIN`
  Quand je clique sur « Nouvelle race », saisis le code `xenon` et le nom « Xénon », puis « Enregistrer »
  Alors je reviens sur `/races`, la notification « Race créée. » s'affiche
  Et la ligne `xenon` « Xénon » est présente

Scénario : création avec données invalides
  Étant donné que je suis connecté en `ROLE_ADMIN`
  Quand je saisis le code « Xenon Prime » et un nom vide, puis « Enregistrer »
  Alors je vois « Minuscules, chiffres et « _ » uniquement (ex. argon_federation). » et « Le nom est obligatoire. »
  Et aucune requête de création n'est envoyée

Scénario : code déjà utilisé
  Étant donné la race `argon`
  Quand je crée une race avec le code `argon`
  Alors je vois « Ce code est déjà utilisé. » et je reste sur le formulaire

Scénario : renommage
  Étant donné la race `argon` « Argon » et que je suis `ROLE_ADMIN`
  Quand je clique sur « Modifier » de la ligne argon
  Alors le code `argon` est affiché sans être modifiable
  Quand je remplace le nom par « Argoniens » et clique sur « Enregistrer »
  Alors je vois « Race modifiée. » et la ligne `argon` « Argoniens »

Scénario : suppression confirmée
  Étant donné la race `xenon` et que je suis `ROLE_ADMIN`
  Quand je clique sur « Supprimer » de la ligne xenon
  Alors je vois « Supprimer la race « Xénon » ? »
  Quand je confirme
  Alors je vois « Race supprimée. » et la ligne xenon a disparu

Scénario : suppression annulée
  Quand je clique sur « Supprimer » puis « Annuler »
  Alors la race est toujours dans la liste et aucune requête de suppression n'est envoyée

Scénario : accès direct sans permission
  Étant donné que je suis connecté en `ROLE_USER`
  Quand j'ouvre `/races/nouvelle`
  Alors je vois « Accès refusé »

Scénario : race supprimée entre-temps
  Quand j'ouvre `/races/{id d'une race supprimée}/modifier`
  Alors je vois « Cette race n'existe pas ou a été supprimée. » et un lien vers la liste

Tests attendus : un test de bout en bout (Playwright) pour création, renommage et suppression ;
tests de composants pour les messages de validation.

## Contrat d'API
API existante : `GET /api/races`, `GET /api/races/{id}`, `POST /api/races`,
`PATCH /api/races/{id}` (`application/merge-patch+json`, `{"name": "..."}`), `DELETE /api/races/{id}`.
(dev-back : compléter si un détail diffère.)

## Hors périmètre
- Recherche et filtres sur la liste (peu de races dans le jeu de base).
- Modification du code.
- Tri par colonne au clic.
