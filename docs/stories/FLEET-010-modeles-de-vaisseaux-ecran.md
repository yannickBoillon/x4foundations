# FLEET-010 — Modèles de vaisseaux : écran d'administration

Statut : prête
Priorité : haute
Périmètre : front

## Contexte
Écran de l'API livrée par FLEET-009. C'est aussi le premier écran avec une **page de détail** :
elle accueillera ensuite les sections Emplacements (FLEET-011), Disponibilité (FLEET-012),
Logiciels compatibles (FLEET-018), Recette (FLEET-022) et Prix (FLEET-024).

## Récit
En tant qu'administrateur du référentiel, je veux consulter et maintenir les modèles de vaisseaux
depuis le back-office afin de constituer le catalogue sans manipuler l'API.

## Règles métier
Conforme au modèle d'écran FLEET-006, avec les particularités suivantes.

Liste — `/modeles-de-vaisseaux`, titre « Modèles de vaisseaux » :
- Colonnes : « Code », « Nom », « Race », « Taille », « Rôle », « Mk ».
- Filtres cumulables : « Race », « Taille », « Rôle » (listes déroulantes, option « Tous / Toutes »).
- Le nom de chaque ligne est un lien vers la page de détail.
- Vide : « Aucun modèle de vaisseau pour le moment. » ; erreur : « Impossible de charger les modèles de vaisseaux. »

Détail — `/modeles-de-vaisseaux/{id}`, titre = nom du modèle :
- Toutes les caractéristiques, regroupées en blocs : « Identité » (code, nom, race, taille, rôle,
  variante, Mk), « Coque et équipage » (coque, masse, équipage max), « Soute » (volume, type),
  « Hangar et amarrage » (quais S, quais M, capacité du hangar), « Stockage » (missiles, drones,
  déployables).
- Type de soute affiché en français : « Conteneurs », « Solides », « Liquides » ; « Aucune soute »
  si le volume est 0.
- Une variante absente s'affiche « — ».
- Avec la permission d'écriture : boutons « Modifier » et « Supprimer ».
- Modèle inexistant : « Ce modèle de vaisseau n'existe pas ou a été supprimé. »

Formulaire (création `/modeles-de-vaisseaux/nouveau`, modification `/modeles-de-vaisseaux/{id}/modifier`) :
- Tous les champs de FLEET-009, avec les mêmes règles ; code en lecture seule en modification.
- Race, Taille, Rôle et Type de soute en listes déroulantes.
- Le champ « Type de soute » n'est actif que si le volume de soute est supérieur à 0.
- Messages de validation : obligatoire « Ce champ est obligatoire. » ; entier ≥ 0 « Saisissez un
  entier positif ou nul. » ; strictement positif « Saisissez une valeur supérieure à 0. » ; type de
  soute manquant alors que le volume > 0 « Choisissez le type de soute. ».
- Succès : redirection vers la page de détail et notification « Modèle de vaisseau créé. » ou
  « Modèle de vaisseau modifié. ».

Suppression (depuis la liste ou le détail) : confirmation « Supprimer le modèle « <nom> » ? »,
puis retour à la liste et « Modèle de vaisseau supprimé. ».

## Permissions
- `ROLE_PERMISSION_SHIP_MODEL_READ` : menu « Modèles de vaisseaux », liste, détail.
- `ROLE_PERMISSION_SHIP_MODEL_WRITE` (`ROLE_CATALOG_MANAGER`, hérité par `ROLE_ADMIN`) :
  création, modification, suppression.

## Critères d'acceptation
Scénario : liste filtrée
  Étant donné 2 modèles argon L destroyer et 1 modèle teladi S chasseur léger
  Quand j'ouvre `/modeles-de-vaisseaux` et filtre sur Taille « L »
  Alors seules les 2 lignes argon sont affichées

Scénario : détail
  Étant donné le modèle « Behemoth Vanguard » de FLEET-009 (soute 3800, conteneurs)
  Quand je clique sur son nom
  Alors j'arrive sur sa page de détail et je lis « Conteneurs », « 3800 », « Vanguard », « Destroyer », « Argon »

Scénario : création
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je remplis le formulaire avec les valeurs du Behemoth Vanguard et clique sur « Enregistrer »
  Alors j'arrive sur la page de détail du modèle avec la notification « Modèle de vaisseau créé. »

Scénario : validation du formulaire
  Quand je saisis Coque 0, Équipage -1, Volume de soute 100 sans type de soute, puis « Enregistrer »
  Alors je vois « Saisissez une valeur supérieure à 0. », « Saisissez un entier positif ou nul. »
  et « Choisissez le type de soute. »
  Et aucune requête n'est envoyée

Scénario : type de soute désactivé
  Quand le volume de soute vaut 0
  Alors le champ « Type de soute » est désactivé et vide

Scénario : code déjà utilisé
  Quand je crée un modèle avec un code déjà utilisé par une ware
  Alors je vois « Ce code est déjà utilisé. »

Scénario : lecture seule
  Étant donné que je suis `ROLE_USER`
  Quand j'ouvre la liste puis un détail
  Alors je ne vois ni « Nouveau modèle », ni « Modifier », ni « Supprimer »
  Et `/modeles-de-vaisseaux/nouveau` affiche « Accès refusé »

Scénario : suppression
  Étant donné que je suis `ROLE_CATALOG_MANAGER` sur la page de détail d'un modèle
  Quand je clique sur « Supprimer » et confirme
  Alors j'arrive sur la liste avec « Modèle de vaisseau supprimé. » et le modèle n'y figure plus

Scénario : listes déroulantes vides
  Étant donné qu'aucun rôle de vaisseau n'existe
  Quand j'ouvre le formulaire de création
  Alors la liste « Rôle » affiche « Aucun rôle disponible » et un lien vers `/roles-de-vaisseau`

## Contrat d'API
Celui de FLEET-009.

## Hors périmètre
- Sections Emplacements, Disponibilité, Logiciels, Recette, Prix (stories dédiées).
- Duplication d'un modèle, import en masse.
- Recherche plein texte.
