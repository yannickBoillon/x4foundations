# FLEET-025 — Administration des utilisateurs et de leurs rôles

Statut : prête
Priorité : basse
Périmètre : back + front

## Contexte
L'API Users existe : liste, détail, inscription publique, attribution et retrait d'un rôle. Elle
vérifie aujourd'hui le **rôle** `ROLE_ADMIN` directement, contrairement à la règle de SPEC §4 et
de `CLAUDE.md` (le code ne vérifie que des permissions). Il n'y a pas d'écran pour gérer les rôles
des utilisateurs : sans lui, attribuer un rôle passe par l'API ou la console.

## Récit
En tant qu'administrateur, je veux consulter les utilisateurs et leur attribuer ou retirer des
rôles depuis le back-office afin de gérer les droits sans passer par la console.

## Règles métier
API :
- Les opérations réservées aux administrateurs vérifient des permissions :
  - liste et détail de n'importe quel utilisateur : `ROLE_PERMISSION_USER_READ` ;
  - attribution et retrait d'un rôle : `ROLE_PERMISSION_USER_ROLE_WRITE`.
- Inchangé : un utilisateur peut lire son propre détail ; l'inscription reste publique ;
  `ROLE_USER` ne peut pas être retiré ; seuls les vrais rôles (énumération `Role`) peuvent être
  attribués, jamais une permission (`ROLE_PERMISSION_*` refusé, 422).
- **Un administrateur ne peut pas se retirer son propre rôle `ROLE_ADMIN`** (décision SPEC §4,
  ex-question n° 13) : refus 422, message « Vous ne pouvez pas retirer votre propre rôle
  administrateur. ». Il peut en revanche retirer `ROLE_ADMIN` à un autre administrateur, et se
  retirer ses autres rôles.
- La liste des rôles attribuables est fournie par l'API (`ROLE_USER`, `ROLE_PILOT`,
  `ROLE_FLEET_COMMANDER`, `ROLE_CATALOG_MANAGER` créé par FLEET-026, `ROLE_ADMIN`) : le front ne
  la code pas en dur.

Écran — `/utilisateurs`, section « Administration » du menu :
- Liste « Email », « Rôles », triée par email, 30 par page ; vide « Aucun utilisateur. » ; erreur
  « Impossible de charger les utilisateurs. ».
- Détail `/utilisateurs/{id}` : email, rôles attribués avec « Retirer » (absent pour `ROLE_USER`),
  liste déroulante des rôles non attribués + « Attribuer ». Notifications « Rôle attribué. »,
  « Rôle retiré. ». Confirmation « Retirer le rôle <rôle> à <email> ? ».
- Rôles affichés avec un libellé français (Utilisateur, Pilote, Commandant de flotte,
  Gestionnaire du référentiel, Administrateur) et leur code.
- Sur son propre compte, un administrateur ne voit pas « Retirer » à côté de `ROLE_ADMIN`.

## Permissions
- `ROLE_PERMISSION_USER_READ` → `ROLE_ADMIN` uniquement (pas `ROLE_CATALOG_MANAGER`)
- `ROLE_PERMISSION_USER_ROLE_WRITE` → `ROLE_ADMIN` uniquement (pas `ROLE_CATALOG_MANAGER`)

## Critères d'acceptation
Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste des utilisateurs               | ROLE_USER   | 403     |
  | liste des utilisateurs               | ROLE_ADMIN  | 200     |
  | détail de son propre compte          | ROLE_USER   | 200     |
  | détail d'un autre compte             | ROLE_USER   | 403     |
  | attribution / retrait d'un rôle      | ROLE_USER   | 403     |
  | liste des utilisateurs               | ROLE_CATALOG_MANAGER | 403 |
  | attribution / retrait d'un rôle      | ROLE_CATALOG_MANAGER | 403 |
  | attribution / retrait d'un rôle      | ROLE_ADMIN  | 200     |

Scénario : plus aucune vérification de rôle dans le code
  Quand on recherche `is_granted('ROLE_ADMIN')` dans `src/`
  Alors aucune occurrence n'est trouvée

Scénario : attribution d'un rôle
  Étant donné `pilote@example.com` avec seulement `ROLE_USER`
  Quand un `ROLE_ADMIN` lui attribue `ROLE_PILOT`
  Alors ses rôles sont `ROLE_USER` et `ROLE_PILOT`

Scénario : permission non attribuable
  Quand un `ROLE_ADMIN` attribue `ROLE_PERMISSION_RACE_WRITE` à un utilisateur
  Alors la réponse est 422

Scénario : ROLE_USER non retirable
  Quand un `ROLE_ADMIN` retire `ROLE_USER` à un utilisateur
  Alors la réponse est 422 et l'écran n'affiche jamais « Retirer » pour ce rôle

Scénario : retrait de son propre rôle administrateur
  Étant donné l'administrateur `admin@example.com`
  Quand il se retire `ROLE_ADMIN`
  Alors la réponse est 422 « Vous ne pouvez pas retirer votre propre rôle administrateur. »
  Et il a toujours `ROLE_ADMIN`
  Et sur `/utilisateurs/{son id}`, aucun bouton « Retirer » n'est affiché à côté de « Administrateur »

Scénario : retrait du rôle administrateur d'un autre
  Étant donné les administrateurs `admin@example.com` et `admin2@example.com`
  Quand `admin@example.com` retire `ROLE_ADMIN` à `admin2@example.com`
  Alors la réponse est 200 et `admin2@example.com` n'a plus `ROLE_ADMIN`

Scénario : attribution du rôle gestionnaire du référentiel
  Quand un `ROLE_ADMIN` attribue « Gestionnaire du référentiel » à `pilote@example.com` depuis l'écran
  Alors je vois « Rôle attribué. » et « Gestionnaire du référentiel » dans ses rôles

Scénario : écran
  Étant donné que je suis `ROLE_ADMIN`
  Quand j'ouvre `/utilisateurs`, puis le détail de `pilote@example.com`, et attribue « Pilote »
  Alors je vois « Rôle attribué. » et « Pilote » dans ses rôles

Scénario : menu
  Étant donné que je suis `ROLE_USER`
  Alors l'entrée « Utilisateurs » et la section « Administration » sont absentes du menu
  Et `/utilisateurs` affiche « Accès refusé »

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Création, suppression, désactivation de compte depuis l'écran.
- Changement d'email ou de mot de passe d'un autre utilisateur.
- Modification des permissions d'un rôle (fixées dans la configuration).
