# Spécification fonctionnelle — Fleet API

> Document de travail : il décrit l'univers à représenter et sert de référence
> pour la modélisation. Les points encore ouverts sont listés en fin de document.

## 0. Principes

- **Univers : X4: Foundations.** Le référentiel colle le plus possible au jeu
  (races, factions, tailles, rôles, équipements). Les écarts volontaires sont
  signalés explicitement.
- **Périmètre actuel : le référentiel** (catalogue) — ce qui existe dans
  l'univers : modèles de vaisseaux, équipements, mods, logiciels, races,
  factions… Les vaisseaux configurés par les acheteurs viendront ensuite
  (voir section 2).
- **Jeu de base uniquement** : les extensions (Split Vendetta, Cradle of
  Humanity, Tides of Avarice, Kingdoms End, Timelines…) ne sont pas gérées pour
  l'instant.
- Les données du référentiel sont issues du jeu. Elles devront être vérifiées
  dans le jeu (ou ses fichiers) : la version initiale de ce document a été
  rédigée de mémoire.

## 1. Référentiel

### 1.1 Race

Peuple qui **conçoit** un modèle de vaisseau ou un équipement. Jeu de base :
Argon, Paranid, Teladi, Xenon, Kha'ak (Split, Terran et Boron viennent des
extensions).

### 1.2 Faction

Organisation politique qui **produit et vend** : Fédération Argon, République
d'Antigone, Compagnie Teladi, Ministère des Finances, Godrealm des Paranid,
Ordre Sacré, pirates…

- Une faction appartient à une race.
- Une race peut avoir plusieurs factions.

### 1.2 bis Disponibilité par faction

Comme dans le jeu, un modèle de vaisseau, un équipement, un mod ou un logiciel
n'est **vendu que par certaines factions**. Le référentiel indique, pour chaque
élément, les factions qui le vendent.

### 1.3 Taille

`XS`, `S`, `M`, `L`, `XL`.

La taille s'applique aux vaisseaux, aux emplacements et aux équipements : un
emplacement n'accepte qu'un équipement de sa taille.

### 1.4 Rôle (catégorie)

Fonction du vaisseau, distincte de sa taille. Exemples :

| Taille | Rôles                                                              |
|--------|--------------------------------------------------------------------|
| S      | chasseur léger, chasseur lourd, intercepteur, éclaireur, cargo, mineur |
| M      | corvette, canonnière, cargo, mineur                                |
| L      | frégate, destroyer, cargo, mineur, ravitailleur                     |
| XL     | porte-vaisseaux, cuirassé, constructeur, ravitailleur               |

(Liste à compléter et vérifier.)

**Décision** : aucun contrôle de cohérence entre rôle et taille. Le tableau ci-dessus est
indicatif ; un même rôle (ex. « cargo ») sert pour plusieurs tailles et l'API accepte toute
combinaison rôle / taille.

### 1.5 Modèle de vaisseau

Fiche de catalogue, par exemple « Behemoth Vanguard » (destroyer argon).

| Caractéristique   | Description                                                    |
|-------------------|----------------------------------------------------------------|
| Nom               | Nom du modèle                                                  |
| Race              | Race conceptrice                                               |
| Taille            | S, M, L ou XL                                                  |
| Rôle              | Chasseur, destroyer, …                                          |
| Variante          | Vanguard, Sentinel, Raider…                                     |
| Version           | Mk1, Mk2…                                                       |
| Coque             | Points de coque                                                |
| Masse / inertie   | Comportement en vol                                            |
| Équipage max      | Nombre de membres d'équipage                                   |
| Soute             | Volume et type (conteneurs, solides, liquides)                  |
| Hangar / amarrage | Capacité en vaisseaux S et M, nombre de quais                  |
| Stockage          | Missiles, drones, déployables (satellites, mines…)             |
| Prix              | Voir section 1.11 (table de prix dédiée, historisée)            |
| Fabrication       | Recette : marchandises nécessaires à la construction           |
| Emplacements      | Liste des emplacements d'équipement (voir 1.6)                 |

### 1.6 Emplacement (slot)

Point de montage d'un équipement sur un modèle de vaisseau.

- **Type** : moteur, bouclier, propulseur, arme fixe, tourelle.
- **Taille** : un emplacement n'accepte qu'un équipement de sa taille.
- **Position** sur le vaisseau : **simple libellé** pour le moment (avant,
  arrière, dessus, dessous, bâbord, tribord…).
- **Groupe** (optionnel) : sur les vaisseaux L et XL, tourelles et boucliers
  sont rassemblés en groupes (par exemple « tourelles avant »).

Un emplacement reçoit **un seul** équipement.

### 1.7 Équipements

Catalogue commun : un même équipement peut être monté sur plusieurs modèles,
dès lors que le type et la taille de l'emplacement correspondent.

Caractéristiques communes : nom, type, taille, race, niveau (Mk1/2/3).
Le prix est géré à part (section 1.11).

| Type           | Caractéristiques spécifiques (à préciser)                      |
|----------------|----------------------------------------------------------------|
| Moteur         | Spécialité (combat, voyage, polyvalent), poussée, vitesse de voyage |
| Bouclier       | Capacité, vitesse de recharge, délai de recharge               |
| Propulseur     | Manœuvrabilité : poussée latérale, poussée de rotation         |
| Arme fixe      | Tire dans l'axe du vaisseau ; dégâts, cadence, portée, chauffe |
| Tourelle       | Arme pivotante ; mêmes caractéristiques qu'une arme            |
| Lanceur de missiles | Existe en arme fixe et en tourelle                        |

**Décisions** :

- **Caractéristiques** : on démarre avec les colonnes de `docs/MODEL.md` (premier jet) ; une
  caractéristique supplémentaire s'ajoute ensuite par promotion en colonne (voir §5).
- **Propulseurs** : aucune limite de taille (`S`, `M`, `L`, `XL` acceptées) tant que la
  limitation aux vaisseaux S et M n'a pas été vérifiée dans les fichiers du jeu (voir §8).
- **Familles d'armes** (`kind`) : liste fermée pour le jeu de base, à vérifier dans le jeu :
  `pulse_laser` (laser à impulsions), `beam_emitter` (émetteur de rayon), `mortar` (mortier),
  `bolt_repeater` (répéteur), `plasma_cannon` (canon à plasma), `shard_battery` (canon à éclats),
  `flak` (flak), `missile_launcher` (lanceur de missiles). Ajouter une famille demande une
  évolution (déploiement).
- Armes fixes et tourelles partagent la même fiche ; seul le montage (`fixed` / `turret`) les
  distingue.

### 1.8 Modifications d'équipement (mods)

Améliorations appliquées à un équipement ou au vaisseau, comme dans X4.

| Cible            | Exemples d'effets (à vérifier)                               |
|------------------|--------------------------------------------------------------|
| Arme / tourelle  | Dégâts, cadence, portée, chauffe, vitesse des projectiles     |
| Moteur           | Poussée, vitesse de voyage, accélération                      |
| Bouclier         | Capacité, vitesse et délai de recharge                       |
| Vaisseau (coque) | Points de coque, masse, drag, capacité de soute…              |

Pour chaque mod :

- **Qualité** : basique, avancée, exceptionnelle.
- **Effet principal** avec une plage de valeurs (min / max), et éventuellement
  des **effets secondaires** (bonus ou malus).
- **Fabrication** : recette à partir de matériaux (voir 1.12).

**Décisions** :

- **Exactement un effet principal** par mod, et 0 à n effets secondaires ; une même
  caractéristique au plus une fois par mod.
- **Valeurs en multiplicateur** : 1,05 = +5 % ; 0,90 = −10 % (malus).
- **Seule contrainte de compatibilité : la cible** (pas de contrainte de taille ni de type
  d'arme pour l'instant). La cible n'est pas modifiable après création.
- **Caractéristiques modifiables par cible** (liste fermée, reprise du tableau ci-dessus) :
  - arme / tourelle : `damage`, `fire_rate`, `range`, `heat`, `projectile_speed` ;
  - moteur : `thrust`, `travel_speed`, `acceleration` ;
  - bouclier : `capacity`, `recharge_rate`, `recharge_delay` ;
  - vaisseau : `hull`, `mass`, `drag`, `cargo_capacity`.

À noter : dans le jeu, la valeur d'un mod est tirée au hasard dans sa plage à
la fabrication. Le référentiel décrit les plages ; la valeur tirée concerne un
mod réellement fabriqué (voir section 2).

Les peintures (mods esthétiques) ne sont pas gérées pour l'instant.

### 1.9 Logiciels

Logiciels installables sur un vaisseau, avec un niveau (Mk1, Mk2…). Exemples
(à vérifier) : ordinateur d'amarrage, assistance de vol, scanner longue portée,
scanner d'objets, ordinateur de visée, ordinateur de commerce.

- Un modèle de vaisseau indique quels logiciels il peut recevoir.
- Un seul niveau par logiciel installé (Mk1 **ou** Mk2).

**Décisions** : la liste ci-dessus est la liste fermée des types de logiciels du jeu de base
(`docking_computer`, `flight_assist`, `long_range_scanner`, `object_scanner`,
`targeting_computer`, `trading_computer`). Chaque niveau est un élément distinct du
catalogue, et il n'existe **qu'un seul logiciel par couple (type, Mk)**.

### 1.10 Consommables

Missiles, drones, satellites, mines. À détailler plus tard.

### 1.11 Prix

Les prix évoluent : ils sont stockés dans une **table dédiée**, comme sur un
site e-commerce, et non comme une colonne de l'élément vendu.

- Un prix concerne un élément du référentiel : modèle de vaisseau, équipement,
  mod ou logiciel.
- Montant en **crédits** : prix minimum, moyen et maximum du jeu.
- **Période de validité** (début, fin éventuelle) : un nouveau prix ferme le
  précédent, ce qui conserve l'historique.
- Le **prix courant** est celui dont la période couvre la date du jour.

**Décisions** :

- **Un seul prix par élément**, quelle que soit la faction qui le vend (comme `wares.xml`).
  Un prix par faction pourra être ajouté plus tard (faction facultative) sans casser l'existant.
- **Un prix n'est pas modifiable.** Seul le **dernier** prix d'un élément peut être supprimé
  (correction d'une erreur de saisie) ; le prix précédent redevient alors ouvert (sans date de fin).
- **Supprimer un élément supprime son historique de prix.**
- Les matériaux (1.12) n'ont pas de prix pour l'instant.

### 1.12 Matériaux et recettes

Dans le périmètre, en fin de backlog.

- **Matériau** (marchandise utilisée en fabrication : pièces de coque, claytronique…) : un code
  et un nom, sans autre caractéristique pour l'instant.
- **Recette** : liste d'ingrédients (matériau, quantité entière) pour un modèle de vaisseau,
  un équipement, un mod ou un logiciel. Au plus une recette par élément ; pas de durée de
  fabrication ni de méthodes de production multiples (par race) pour l'instant. Un matériau
  n'a pas de recette.

### 1.13 Suppression d'un élément référencé

- **Refus** de supprimer un élément encore utilisé par un autre (race d'une faction ou d'un
  élément du catalogue, faction qui vend, rôle utilisé par un modèle, logiciel accepté par un
  modèle, matériau d'une recette) : réponse 409 avec un message explicite. Aucune suppression
  en cascade entre éléments du référentiel.
- Les données qui **composent** un élément disparaissent avec lui : emplacements, effets d'un
  mod, liens de disponibilité, logiciels acceptés, recette, historique de prix.

## 2. Plus tard : configuration par l'acheteur

Hors périmètre pour l'instant. À terme, sur le principe d'un site e-commerce,
un **acheteur construira son vaisseau** à partir du référentiel :

- il choisit un **modèle** ;
- il choisit l'**équipement** de chaque emplacement, compatible en type et en
  taille ;
- il ajoute **logiciels** et **mods** ;
- **prix** = prix de la coque + équipements + logiciels + mods, en crédits ;
- il n'a accès qu'aux éléments vendus par la faction auprès de laquelle il
  achète (à préciser).

Le référentiel doit donc être conçu dès maintenant pour permettre ce calcul et
ces contrôles de compatibilité.

## 3. Fidélité à X4

Le référentiel suit le jeu, **sans écart volontaire**. En particulier, pas de
générateur d'énergie : il n'existe pas dans X4 (il existait dans X3).

## 4. Droits d'accès : permissions

L'accès au référentiel est contrôlé par des **permissions** : chacune autorise
une action précise sur une ressource, par exemple « lire les modèles de
vaisseaux » ou « modifier les équipements ».

- **La lecture du référentiel est réservée aux utilisateurs connectés.**
  Aucun accès anonyme.
- **Rôles = regroupements de permissions**, définis dans la hiérarchie des rôles
  de `config/packages/security.yaml` (`role_hierarchy`). Un utilisateur reçoit
  des rôles ; chaque rôle donne accès à ses permissions spécifiques. Exemple :

  ```yaml
  role_hierarchy:
      ROLE_USER:
          - ROLE_PERMISSION_SHIP_MODEL_READ
          - ROLE_PERMISSION_EQUIPMENT_READ
      ROLE_CATALOG_MANAGER:
          - ROLE_USER
          - ROLE_PERMISSION_SHIP_MODEL_WRITE
          - ROLE_PERMISSION_EQUIPMENT_WRITE
          - ROLE_PERMISSION_PRICE_WRITE
      ROLE_ADMIN:
          - ROLE_CATALOG_MANAGER
  ```

- Le code ne vérifie jamais un rôle, **uniquement des permissions**
  (`is_granted('ROLE_PERMISSION_SHIP_MODEL_WRITE')`). Les rôles ne servent qu'à les
  regrouper.
- **Nommage : `ROLE_PERMISSION_<RESSOURCE>_<ACTION>`.** Le préfixe `ROLE_` est
  imposé par le `RoleVoter` de Symfony, qui ne traite que les attributs
  commençant par `ROLE_` : aucun voter spécifique n'est nécessaire. Le segment
  `PERMISSION_` distingue les permissions des vrais rôles.
- Seuls les vrais rôles (énumération `Role`) peuvent être attribués à un
  utilisateur ; une permission ne s'obtient qu'à travers un rôle.
- Conséquence : la liste des rôles et de leurs permissions est fixée dans la
  configuration ; la modifier demande un déploiement.

**Décision : répartition des rôles.**

| Rôle | Permissions |
|---|---|
| `ROLE_USER` | toutes les permissions `*_READ` du référentiel (races, factions, rôles de vaisseau, modèles, équipements, logiciels, mods, matériaux, disponibilité, recettes, prix) |
| `ROLE_CATALOG_MANAGER` (nouveau) | `ROLE_USER` + toutes les permissions `*_WRITE` du référentiel, y compris prix, disponibilité et recettes |
| `ROLE_ADMIN` | `ROLE_CATALOG_MANAGER` + administration des utilisateurs (`USER_READ`, `USER_ROLE_WRITE`) |
| `ROLE_PILOT`, `ROLE_FLEET_COMMANDER` | conservés, sans permission propre jusqu'à la gestion de flotte |

- La disponibilité, les recettes et les prix ont des **permissions dédiées**
  (`AVAILABILITY_*`, `RECIPE_*`, `PRICE_*`), distinctes de celles des fiches techniques,
  même si elles sont aujourd'hui données au même rôle.
- `ROLE_CATALOG_MANAGER` est créé par FLEET-026, avant les premières stories qui ajoutent des
  permissions d'écriture au référentiel.
- **Un administrateur ne peut pas se retirer son propre `ROLE_ADMIN`** (refus 422), pour ne
  jamais se retrouver sans administrateur.

## 5. Choix de modélisation : pas d'EAV

Le modèle EAV (Entité-Attribut-Valeur) a été envisagé à cause du nombre de
caractéristiques. **Il n'est pas retenu**, pour les raisons suivantes :

- **Les caractéristiques sont connues à l'avance.** Ce sont des concepts stables
  du domaine, pas des attributs ajoutés à la volée par les utilisateurs.
- **Types et contraintes perdus.** En EAV, toutes les valeurs sont stockées de la
  même façon : plus de typage, de `NOT NULL`, de clés étrangères ni de validation
  simple au niveau de la base.
- **Requêtes coûteuses.** Une question simple (« les destroyers argon coûtant
  moins de X ») devient une série de jointures, difficile à indexer et à filtrer.
- **Le domaine est fait de relations** (modèle → emplacements → équipements),
  que l'EAV gère mal.

**Approche retenue :**

1. **Modèle relationnel classique** : une entité par concept, avec des colonnes
   typées. Les caractéristiques se répartissent entre ces entités.
2. **Héritage pour les équipements** : un équipement commun et des types
   spécialisés (moteur, bouclier, arme…) portant leurs propres colonnes.
   **Décision** : héritage Doctrine `JOINED` (MODEL §6.1) accepté pour le catalogue ;
   Elasticsearch prendra le relais pour les listes volumineuses.
3. **Colonne JSON (`jsonb` PostgreSQL) en complément, si besoin**, pour des
   caractéristiques secondaires. Une caractéristique qui devient importante est
   promue en vraie colonne.
4. **Elasticsearch** pour la recherche et les filtres multicritères.

## 6. Source des données du référentiel

**Décision : pour le moment, le référentiel est alimenté uniquement via l'API.**
La création, la modification et la suppression des données du référentiel
passent par les endpoints de l'API.

Piste pour plus tard : un **import depuis les fichiers du jeu**. Une fois
extraites des archives `cat/dat`, les données sont en XML (`libraries/wares.xml`
pour les prix et recettes, fichiers *macro* pour les vaisseaux et équipements).

## 7. Décisions prises

| Sujet                    | Décision                                                    |
|--------------------------|-------------------------------------------------------------|
| Source du référentiel    | Saisie via l'API uniquement (import du jeu : plus tard)     |
| Extensions               | Jeu de base uniquement                                      |
| Position d'un emplacement | Simple libellé                                             |
| Périmètre                | Référentiel seul ; configuration par l'acheteur plus tard   |
| Fidélité à X4            | Totale, pas de générateur d'énergie                         |
| Mods et logiciels        | Inclus dès maintenant                                       |
| Droits d'accès           | Permissions ; rôles = regroupements via `role_hierarchy`    |
| Lecture du référentiel   | Réservée aux utilisateurs connectés                         |
| Prix                     | Table dédiée historisée, en crédits (min / moyen / max)     |
| Disponibilité            | Chaque élément n'est vendu que par certaines factions       |
| Prix par faction (ex-Q1) | Non : un seul prix par élément ; faction facultative possible plus tard (§1.11) |
| Rôles (ex-Q2)            | `ROLE_USER` lecture, nouveau `ROLE_CATALOG_MANAGER` écriture du référentiel (dont prix, disponibilité, recettes), `ROLE_ADMIN` = gestionnaire + utilisateurs ; `ROLE_PILOT` et `ROLE_FLEET_COMMANDER` conservés sans permission (§4) |
| Permissions dédiées (ex-Q2) | `AVAILABILITY_*`, `RECIPE_*`, `PRICE_*` distinctes des fiches techniques (§4) |
| Héritage (ex-Q4)         | Doctrine `JOINED` pour les wares et équipements (§5)         |
| Matériaux et recettes (ex-Q5) | Dans le périmètre, en fin de backlog ; matériau = code + nom ; recette = ingrédients (matériau, quantité), sans durée ni méthodes multiples (§1.12) |
| Caractéristiques des équipements (ex-Q6) | Démarrage avec les colonnes de MODEL.md, ajouts ultérieurs par promotion en colonne (§1.7) |
| Taille des propulseurs (ex-Q7) | Aucune limite (S à XL) tant que la limite S/M n'est pas vérifiée dans le jeu (§1.7) |
| Familles d'armes (ex-Q8) | Liste fermée de 8 familles (§1.7), à vérifier dans le jeu     |
| Logiciels (ex-Q9)        | Liste fermée de 6 types (§1.9) ; un seul logiciel par couple (type, Mk) |
| Effets des mods (ex-Q10) | Un effet principal exactement, 0 à n secondaires, multiplicateurs, seule contrainte = la cible ; caractéristiques par cible fixées (§1.8) |
| Correction des prix (ex-Q11) | Prix non modifiables ; seul le dernier est supprimable (le précédent redevient ouvert) ; historique supprimé avec l'élément (§1.11) |
| Suppression d'un élément référencé (ex-Q12) | Refus 409 avec message ; les données qui composent l'élément disparaissent avec lui (§1.13) |
| Retrait de son propre `ROLE_ADMIN` (ex-Q13) | Refusé (422) (§4)                                      |
| Rôle et taille d'un vaisseau (ex-Q14) | Aucun contrôle de cohérence (§1.4)               |
| Erreurs client (recettes FLEET-001 et FLEET-003) | Jamais de 500 sur une entrée client ; 400 si le corps est illisible ; 422 avec `violations` pour une donnée invalide, y compris un mauvais type ; champs inconnus ou en lecture seule ignorés ; noms normalisés avant validation ; comportements standard de Symfony, API Platform et Lexik acceptés (§9, FLEET-027) |

## 8. Questions ouvertes

Les questions n° 1, 2 et 4 à 14 ont été tranchées le 2026-12-24 (recommandations du PO
acceptées) : voir §7. Aucune question ne bloque le backlog. Il reste (numérotation
d'origine conservée) :

- **Q3. Prix d'un vaisseau configuré** (plus tard) : quel prix retenir parmi
  minimum / moyen / maximum ?
  *Recommandation* : à trancher avec la configuration par l'acheteur (§2).
  *Bloque* : rien dans le backlog actuel.
- **Q15. Vérifications dans les fichiers du jeu** (non bloquant) : plusieurs décisions
  reposent sur des données rédigées de mémoire et devront être confrontées au jeu de base
  (`libraries/wares.xml`, fichiers *macro*) :
  - existence de propulseurs L / XL (sinon, limiter la taille des propulseurs à S et M) ;
  - liste des familles d'armes (§1.7 : présence du mortier, familles éventuellement manquantes) ;
  - liste des types de logiciels (§1.9) et des caractéristiques modifiables par les mods (§1.8) ;
  - tableau des rôles de vaisseau (§1.4).

  Toute correction donnera lieu à une story d'évolution. *Bloque* : rien.
- **Q16. Prix des matériaux** (plus tard) : faut-il historiser un prix pour les matériaux,
  comme le fait `wares.xml` ? *Bloque* : rien (matériaux exclus de FLEET-023 pour l'instant).

## 9. Erreurs client (règle transverse à toutes les ressources)

Décidée le 2026-12-24 après les recettes FLEET-001 et FLEET-003. Elle est mise en place par
FLEET-027, et toute story d'API l'applique sans la redéfinir.

- **Jamais de 500 sur une entrée client** : une requête incorrecte reçoit toujours un 4xx.
- **400** : corps illisible (JSON invalide, ou corps vide alors que l'opération en attend un).
- **422 avec `violations[].propertyPath`** : donnée lisible mais invalide (absente, `null`, vide,
  faite d'espaces, trop longue, mauvais format, **mauvais type JSON**, valeur hors liste). Une
  erreur de saisie sur un champ ne renvoie jamais 400. Une règle métier qui ne porte pas sur un
  champ précis renvoie 422 avec le message dans `detail`.
- Inchangés : 401 et 403 (contrôlés avant le corps), 404 (identifiant inconnu ou mal formé),
  409 (code déjà utilisé, élément référencé).
- **Champs inconnus ou en lecture seule** (`id`, `code` en modification) : ignorés sans erreur,
  quel que soit le format JSON.
- **Noms** : les espaces de bord sont retirés avant les contrôles. Un nom fait d'espaces équivaut
  à un nom vide, et la longueur maximale porte sur la valeur sans ces espaces.
- **Comportements standard acceptés tels quels** : 415 (type de contenu), 406 (`Accept`), 405
  avant 401 pour une méthode non prévue, `HEAD` traité comme `GET`, `OPTIONS` → 405. Pour 401,
  seul le code compte, pas le message : tout 401 vaut fin de session côté front.
