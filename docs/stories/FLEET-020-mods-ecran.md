# FLEET-020 — Mods d'équipement : écran d'administration

Statut : prête
Priorité : moyenne
Périmètre : front

## Contexte
Écran de l'API FLEET-019. Particularité : le formulaire gère une liste d'effets dont les
caractéristiques proposées dépendent de la cible. Règles des effets : SPEC §1.8 et FLEET-019
(un effet principal exactement, valeurs en multiplicateur, caractéristiques par cible).

## Récit
En tant que gestionnaire du référentiel, je veux saisir les mods et leurs effets depuis le
back-office afin de tenir à jour le catalogue des améliorations.

## Règles métier
Conforme au modèle d'écran FLEET-006, avec page de détail.

Liste — `/mods`, titre « Mods » :
- Colonnes : « Code », « Nom », « Cible », « Qualité », « Effet principal » (ex. « Dégâts : ×1,05 à ×1,20 »).
- Filtres : Cible, Qualité.
- Cibles en français : Arme, Moteur, Bouclier, Vaisseau ; qualités : Basique, Avancée, Exceptionnelle.
- Vide : « Aucun mod pour le moment. » ; erreur : « Impossible de charger les mods. ».

Libellés français des caractéristiques :
| Valeur             | Libellé              |
|--------------------|----------------------|
| `damage`           | Dégâts               |
| `fire_rate`        | Cadence de tir       |
| `range`            | Portée               |
| `heat`             | Chauffe              |
| `projectile_speed` | Vitesse des projectiles |
| `thrust`           | Poussée              |
| `travel_speed`     | Vitesse de voyage    |
| `acceleration`     | Accélération         |
| `capacity`         | Capacité             |
| `recharge_rate`    | Vitesse de recharge  |
| `recharge_delay`   | Délai de recharge    |
| `hull`             | Points de coque      |
| `mass`             | Masse                |
| `drag`             | Traînée              |
| `cargo_capacity`   | Capacité de soute    |

Valeurs affichées en multiplicateur avec virgule décimale : « ×1,05 ».

Détail — `/mods/{id}` : identité, tableau des effets (Caractéristique, Min, Max, Principal) avec
l'effet principal en premier, section « Vendu par ».

Formulaire :
- Champs Code, Nom, Cible (non modifiable après création : affichée en lecture seule en
  modification), Qualité.
- Bloc « Effets » : « Ajouter un effet » ajoute une ligne (Caractéristique, Min, Max, case
  « Principal ») ; « Retirer » supprime une ligne. À l'ouverture du formulaire de création, une
  ligne vide est présente.
- La liste « Caractéristique » ne propose que celles autorisées pour la cible choisie ; changer la
  cible pendant la création vide les effets déjà saisis, après confirmation « Changer la cible
  supprimera les effets saisis. Continuer ? ».
- Messages de validation avant envoi :
  - Min ou Max vide : « Ce champ est obligatoire. » ;
  - Min ou Max ≤ 0 : « Saisissez une valeur supérieure à 0. » ;
  - Min > Max : « Le minimum doit être inférieur ou égal au maximum. » ;
  - zéro ou plusieurs cases « Principal » cochées : « Un mod doit avoir exactement un effet principal. » ;
  - même caractéristique sur deux lignes : « Cette caractéristique est déjà utilisée. ».
- Libellés : « Nouveau mod », « Mod créé. », « Mod modifié. », « Mod supprimé. »,
  « Supprimer le mod « <nom> » ? ».

## Permissions
- `ROLE_PERMISSION_MOD_READ` (`ROLE_USER`) : menu « Mods », liste, détail.
- `ROLE_PERMISSION_MOD_WRITE` (`ROLE_CATALOG_MANAGER`, hérité par `ROLE_ADMIN`) : création,
  modification, suppression.

## Critères d'acceptation
Scénario : création avec effets
  Étant donné que je suis `ROLE_CATALOG_MANAGER`
  Quand je crée un mod cible Arme, qualité Basique, avec un effet principal Dégâts 1,05 – 1,20
  et un effet secondaire Chauffe 1,10 – 1,30
  Alors je vois « Mod créé. » et le détail affiche les 2 effets, Dégâts en premier

Scénario : liste
  Étant donné le mod ci-dessus
  Quand j'ouvre `/mods`
  Alors sa ligne affiche « Arme », « Basique » et « Dégâts : ×1,05 à ×1,20 »

Scénario : validation des effets
  Quand je saisis un effet avec Min 1,3 et Max 1,1
  Alors je vois « Le minimum doit être inférieur ou égal au maximum. » et aucune requête n'est envoyée

Scénario : effet principal obligatoire et unique
  Quand j'enregistre un mod avec 2 effets dont aucun n'est coché « Principal »
  Alors je vois « Un mod doit avoir exactement un effet principal. » et aucune requête n'est envoyée
  Quand je coche « Principal » sur les 2 effets et enregistre
  Alors je vois le même message et aucune requête n'est envoyée

Scénario : caractéristique en double
  Quand je saisis deux lignes Dégâts et enregistre
  Alors je vois « Cette caractéristique est déjà utilisée. » et aucune requête n'est envoyée

Scénario : caractéristiques filtrées par cible
  Quand je choisis la cible Moteur
  Alors la liste « Caractéristique » propose exactement Poussée, Vitesse de voyage, Accélération

Scénario : changement de cible
  Étant donné un formulaire de création avec la cible Arme et un effet saisi
  Quand je choisis la cible Bouclier
  Alors je vois « Changer la cible supprimera les effets saisis. Continuer ? »
  Quand je confirme
  Alors les effets saisis sont vidés et la liste « Caractéristique » propose Capacité, Vitesse de recharge, Délai de recharge
  Quand je refais l'opération et annule
  Alors la cible reste Arme et l'effet saisi est conservé

Scénario : cible non modifiable
  Étant donné un mod existant de cible Arme
  Quand j'ouvre son formulaire de modification
  Alors la cible « Arme » est affichée sans être modifiable

Scénario : lecture seule
  Étant donné que je suis `ROLE_USER`
  Alors `/mods` n'affiche aucun bouton d'écriture et `/mods/nouveau` affiche « Accès refusé »

Scénario : états
  Étant donné aucun mod
  Alors `/mods` affiche « Aucun mod pour le moment. »
  Étant donné que l'API répond 500 sur la liste
  Alors `/mods` affiche « Impossible de charger les mods. » et « Réessayer »

## Contrat d'API
Celui de FLEET-019.

## Hors périmètre
- Simulation de l'effet d'un mod sur un équipement.
- Recette du mod (FLEET-022).
