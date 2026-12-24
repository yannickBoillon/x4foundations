# FLEET-005 — Front : layout d'administration, navigation et permissions

Statut : prête
Priorité : haute
Périmètre : front

## Contexte
Socle commun à tous les écrans d'administration : structure de page, menu, contrôle des
permissions dans l'interface et affichage homogène des états chargement / vide / erreur. Les
écrans métier (FLEET-006 et suivantes) s'appuient dessus.

## Récit
En tant qu'utilisateur connecté, je veux une interface d'administration cohérente avec un menu
qui ne m'affiche que ce que j'ai le droit de voir, afin de naviguer dans le référentiel sans
tomber sur des actions interdites.

## Règles métier
Layout :
- En-tête : nom de l'application « fleetApi », email de l'utilisateur, bouton « Se déconnecter ».
- Menu latéral en deux sections : « Référentiel » et « Administration ».
- Zone de contenu avec un titre de page.

Navigation :
- Chaque entrée de menu est associée à une permission de lecture ; elle n'est affichée que si
  l'utilisateur possède cette permission (permissions issues de FLEET-003).
- Une section sans aucune entrée visible n'est pas affichée.
- Les entrées sont ajoutées au fur et à mesure des stories, dans cet ordre :
  Référentiel : Races, Factions, Rôles de vaisseau, Modèles de vaisseaux, Moteurs, Boucliers,
  Propulseurs, Armes et tourelles, Logiciels, Mods, Matériaux.
  Administration : Utilisateurs.
- L'entrée de la page courante est mise en évidence.
- Page d'accueil `/` : message « Bienvenue, <email>. » et la liste des entrées du menu accessibles.

Contrôle des permissions dans l'UI :
- Un composant ou utilitaire commun permet d'afficher un élément seulement si l'utilisateur
  possède une permission donnée. Le front ne teste jamais un rôle, uniquement des permissions.
- Une page ouverte directement par son adresse sans la permission requise affiche « Accès refusé »
  et le texte « Vous n'avez pas la permission d'accéder à cette page. »
- Une adresse inconnue affiche « Page introuvable » avec un lien « Retour à l'accueil ».
- Le contrôle dans l'UI est un confort : l'API reste seule garante des droits. Une réponse 403 de
  l'API est affichée avec le message « Vous n'avez pas la permission d'effectuer cette action. »

États communs (composants réutilisables, utilisés par tous les écrans) :
- Chargement : indicateur « Chargement… ».
- Vide : message propre à chaque écran (ex. « Aucune race pour le moment. »).
- Erreur : message propre à chaque écran (ex. « Impossible de charger les races. ») et bouton
  « Réessayer » qui relance la requête.
- Confirmation de suppression : boîte de dialogue « Supprimer <libellé> ? » avec « Supprimer » et
  « Annuler ».
- Notifications : message de succès temporaire après une action (ex. « Race créée. »).
- Erreurs de validation renvoyées par l'API (422) : affichées sous le champ concerné.
- Pagination : boutons « Précédent » / « Suivant » et indication « Page X sur Y » ; masquée s'il
  n'y a qu'une page.

## Permissions
Aucune nouvelle permission côté API.

## Critères d'acceptation
Scénario : layout
  Étant donné que je suis connecté avec `admin@example.com`
  Quand j'ouvre `/`
  Alors je vois « fleetApi », « admin@example.com », « Se déconnecter » et « Bienvenue, admin@example.com. »

Scénario : menu filtré par permission
  Étant donné un utilisateur qui possède `ROLE_PERMISSION_RACE_READ`
  Quand il ouvre `/`
  Alors l'entrée « Races » est visible dans la section « Référentiel »

Scénario : menu sans permission
  Étant donné un utilisateur dont le profil ne contient aucune permission (simulé dans un test de composant)
  Quand il ouvre `/`
  Alors aucune entrée de menu n'est affichée
  Et les sections « Référentiel » et « Administration » sont absentes

Scénario : accès direct sans permission
  Étant donné un utilisateur `ROLE_USER` (sans `ROLE_PERMISSION_RACE_WRITE`)
  Quand il ouvre `/races/nouvelle`
  Alors il voit « Accès refusé » et « Vous n'avez pas la permission d'accéder à cette page. »

Scénario : page inconnue
  Quand j'ouvre `/nimporte-quoi`
  Alors je vois « Page introuvable » et un lien « Retour à l'accueil » qui mène à `/`

Scénario : états communs
  Des tests de composants vérifient, pour les composants communs :
  - l'affichage de « Chargement… » ;
  - l'affichage du message vide fourni ;
  - l'affichage du message d'erreur fourni, et le rappel de la requête au clic sur « Réessayer » ;
  - la boîte de confirmation : « Annuler » ne déclenche rien, « Supprimer » déclenche l'action ;
  - la pagination : « Précédent » désactivé en page 1, « Suivant » désactivé en dernière page.

Scénario : réponse 403 de l'API
  Étant donné une action qui reçoit une réponse 403 de l'API
  Alors le message « Vous n'avez pas la permission d'effectuer cette action. » est affiché
  Et l'utilisateur reste sur la page

## Contrat d'API
Sans objet (utilise FLEET-003).

## Hors périmètre
- Écrans métier (FLEET-006 et suivantes).
- Thème sombre, responsive mobile, internationalisation : interface en français uniquement.
- Recherche globale.
