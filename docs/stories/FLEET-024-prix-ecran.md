# FLEET-024 — Prix historisés : écran

Statut : prête
Priorité : haute
Périmètre : front

## Contexte
Écran de l'API FLEET-023. Les prix sont consultés et saisis depuis la page de détail de chaque
ware (modèles de vaisseaux, équipements, mods, logiciels ; pas les matériaux). Décisions SPEC
§1.11 : un seul prix par élément, prix non modifiables, seul le dernier prix peut être supprimé.

## Récit
En tant qu'administrateur du référentiel, je veux voir le prix courant et l'historique des prix
d'un élément et en saisir un nouveau depuis sa fiche afin de tenir les prix à jour.
En tant qu'utilisateur connecté, je veux voir le prix courant d'un élément.

## Règles métier
- Section « Prix » sur la page de détail de chaque ware concernée.
- En tête de section : « Prix courant : <moyen> Cr (min <min> – max <max>) », montants avec
  séparateur de milliers (ex. « 4 700 000 Cr »). Sans prix courant : « Aucun prix en vigueur. ».
- Historique : tableau « Du », « Au », « Min », « Moyen », « Max », du plus récent au plus ancien ;
  « Au » vaut « en cours » pour le prix ouvert ; la ligne du prix courant est mise en évidence.
  Vide : « Aucun prix enregistré. ».
- Avec la permission d'écriture : bouton « Nouveau prix » ouvrant un formulaire (Min, Moyen, Max,
  « À partir du », date et heure, préremplie à maintenant). Messages : « Saisissez un montant entier
  positif ou nul. », « Le prix moyen doit être compris entre le minimum et le maximum. » ; erreur
  de date renvoyée par l'API affichée sous « À partir du ». Notification « Prix enregistré. ».
- Aucun bouton de modification d'un prix.
- Avec la permission d'écriture : bouton « Supprimer » **uniquement sur la ligne du dernier prix**
  (date de début la plus récente). Confirmation « Supprimer le prix du <date de début> ? Le prix
  précédent redeviendra en cours. ». Notification « Prix supprimé. ». En cas de refus de l'API
  (409), son message est affiché sans quitter la page.
- Dates affichées au format « 01/06/2026 00:00 » (heure locale du navigateur).

## Permissions
- `ROLE_PERMISSION_PRICE_READ` (`ROLE_USER`) : section « Prix ».
- `ROLE_PERMISSION_PRICE_WRITE` (`ROLE_CATALOG_MANAGER`, hérité par `ROLE_ADMIN`) : « Nouveau prix »,
  « Supprimer » sur le dernier prix.

## Critères d'acceptation
Scénario : prix courant et historique
  Étant donné le Behemoth Vanguard avec 2 prix (FLEET-023)
  Quand j'ouvre sa page de détail
  Alors je vois « Prix courant : 4 700 000 Cr » (ou les valeurs du prix en vigueur) et 2 lignes d'historique

Scénario : saisie d'un nouveau prix
  Étant donné que je suis `ROLE_ADMIN`
  Quand je saisis Min 4 100 000, Moyen 4 800 000, Max 5 500 000 et clique sur « Enregistrer »
  Alors je vois « Prix enregistré. », le nouveau prix est courant et l'ancien a une date de fin

Scénario : validation
  Quand je saisis Min 5 000, Moyen 4 000, Max 6 000
  Alors je vois « Le prix moyen doit être compris entre le minimum et le maximum. » et aucune requête n'est envoyée

Scénario : lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors la section « Prix » est visible sans bouton « Nouveau prix »

Scénario : sans prix
  Étant donné une ware sans prix
  Alors je vois « Aucun prix en vigueur. » et « Aucun prix enregistré. »

## Questions ouvertes
Dépend des questions n° 1 et n° 11 (via FLEET-023).

## Contrat d'API
Celui de FLEET-023.

## Hors périmètre
- Graphique d'évolution des prix.
- Saisie de prix en masse.
