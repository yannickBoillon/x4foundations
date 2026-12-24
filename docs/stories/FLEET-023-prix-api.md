# FLEET-023 — Prix historisés : API

Statut : prête
Priorité : haute
Périmètre : back

## Contexte
SPEC §1.11 : les prix évoluent ; ils sont stockés dans une table dédiée, historisée, comme sur un
site e-commerce. Un prix concerne un modèle de vaisseau, un équipement, un mod ou un logiciel ; il
est exprimé en crédits (prix minimum, moyen et maximum du jeu) et a une période de validité. Un
nouveau prix ferme le précédent. Le prix courant est celui dont la période couvre la date du jour.
MODEL : table `price` rattachée à `ware`, montants en entiers (jamais de décimal pour de l'argent),
pas de chevauchement de périodes pour une même ware.

Décisions SPEC §1.11 (ex-questions n° 1 et 11) : un seul prix par élément, quelle que soit la
faction ; un prix n'est pas modifiable ; seul le dernier prix peut être supprimé (le précédent
redevient ouvert) ; l'historique est supprimé avec l'élément.

## Récit
En tant que gestionnaire du référentiel, je veux enregistrer les prix des éléments du catalogue
en conservant l'historique afin de connaître le prix courant et son évolution.

## Règles métier
- Un prix a : `minPrice`, `avgPrice`, `maxPrice` (entiers en crédits, ≥ 0, avec
  `minPrice` ≤ `avgPrice` ≤ `maxPrice`), `validFrom` (date et heure, obligatoire),
  `validTo` (calculée, absente pour le prix en cours).
- Concerne les modèles de vaisseaux, équipements, mods et logiciels livrés. **Pas les matériaux**
  (422, « Cet élément ne peut pas avoir de prix. »).
- Un seul prix par élément : aucune notion de faction sur le prix.
- Ajouter un prix à une ware :
  - si la ware a un prix ouvert (sans `validTo`), celui-ci est fermé à la date `validFrom` du
    nouveau prix ;
  - `validFrom` doit être strictement postérieure au `validFrom` du dernier prix de la ware, sinon
    422 « La date de début doit être postérieure à celle du dernier prix. » ;
  - deux périodes d'une même ware ne se chevauchent jamais ;
  - `validFrom` peut être dans le passé ou dans le futur.
- **Un prix n'est pas modifiable** : aucune opération de modification n'existe.
- **Suppression** : seul le dernier prix d'une ware (celui dont le `validFrom` est le plus récent)
  peut être supprimé. Le prix précédent, s'il existe, redevient ouvert (`validTo` absente).
  Supprimer un autre prix est refusé (409, « Seul le dernier prix peut être supprimé. »).
- Supprimer une ware supprime tout son historique de prix.
- Prix courant d'une ware : celui dont `validFrom` ≤ maintenant et (`validTo` absente ou >
  maintenant). Une ware peut ne pas avoir de prix courant (aucun prix, ou premier prix dans le futur).
- L'historique d'une ware est listé du plus récent au plus ancien.
- La lecture d'une ware de catalogue (modèle, équipement…) n'inclut pas le prix : il se lit à part.

## Permissions
- `ROLE_PERMISSION_PRICE_READ` → `ROLE_USER`
- `ROLE_PERMISSION_PRICE_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`) : ajout et
  suppression d'un prix.
(permissions dédiées, distinctes de celles des fiches techniques, SPEC §4)

## Critères d'acceptation
Scénario : premier prix
  Étant donné le modèle Behemoth Vanguard sans prix
  Quand un `ROLE_CATALOG_MANAGER` ajoute le prix min 4 000 000, moyen 4 700 000, max 5 400 000, à partir du 2026-01-01T00:00:00Z
  Alors la réponse est 201, `validTo` est absent
  Et le prix courant du modèle est ce prix

Scénario : nouveau prix qui ferme le précédent
  Étant donné le prix ci-dessus
  Quand un `ROLE_CATALOG_MANAGER` ajoute un prix à partir du 2026-06-01T00:00:00Z
  Alors l'ancien prix a `validTo` = 2026-06-01T00:00:00Z
  Et l'historique contient 2 prix, le plus récent en premier
  Et le prix courant (à une date postérieure au 2026-06-01) est le nouveau

Scénario : date antérieure ou égale refusée
  Étant donné un dernier prix valable à partir du 2026-06-01T00:00:00Z
  Quand j'ajoute un prix à partir du 2026-03-01T00:00:00Z, puis un autre à partir du 2026-06-01T00:00:00Z
  Alors les deux réponses sont 422 « La date de début doit être postérieure à celle du dernier prix. »
  Et l'historique est inchangé

Scénario : prix futur
  Étant donné une ware sans prix
  Quand j'ajoute un prix à partir d'une date située dans 30 jours
  Alors la réponse est 201 et la ware n'a pas de prix courant

Scénario : suppression du dernier prix (correction d'erreur)
  Étant donné les prix du 2026-01-01 (fermé au 2026-06-01) et du 2026-06-01 (ouvert)
  Quand un `ROLE_CATALOG_MANAGER` supprime le prix du 2026-06-01
  Alors la réponse est 204
  Et l'historique contient 1 prix, celui du 2026-01-01, avec `validTo` absente
  Et ce prix est de nouveau le prix courant

Scénario : suppression d'un prix qui n'est pas le dernier
  Étant donné les prix du 2026-01-01 et du 2026-06-01
  Quand je supprime le prix du 2026-01-01
  Alors la réponse est 409 « Seul le dernier prix peut être supprimé. » et l'historique est inchangé

Scénario : suppression du seul prix
  Étant donné une ware avec un seul prix
  Quand je le supprime
  Alors la réponse est 204 et la ware n'a plus aucun prix

Scénario : un prix n'est pas modifiable
  Quand j'envoie une modification (PATCH ou PUT) sur un prix existant
  Alors la réponse est 405 et le prix est inchangé

Scénario : historique supprimé avec la ware
  Étant donné le Behemoth Vanguard avec 2 prix
  Quand le modèle est supprimé
  Alors la lecture de ses prix par leur identifiant renvoie 404

Scénario : matériau
  Quand j'ajoute un prix au matériau `hullparts`
  Alors la réponse est 422 « Cet élément ne peut pas avoir de prix. »

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | historique, prix courant             | anonyme     | 401     |
  | historique, prix courant             | ROLE_USER   | 200     |
  | ajout, suppression d'un prix         | ROLE_USER   | 403     |
  | ajout, suppression d'un prix         | ROLE_CATALOG_MANAGER | 201 / 204 |

Scénario : données invalides (422, violation sur le champ indiqué)
  | Donnée                                   | Champ     |
  |------------------------------------------|-----------|
  | minPrice -1                              | minPrice  |
  | minPrice 5 000, avgPrice 4 000           | avgPrice  |
  | avgPrice 6 000, maxPrice 5 000           | maxPrice  |
  | montant décimal 100.5                    | champ concerné |
  | montant absent                           | champ concerné |
  | validFrom absente ou mal formée          | validFrom |

Scénario : ware ou prix inexistant
  Quand j'ajoute un prix à une ware d'identifiant inconnu, ou supprime un prix d'identifiant inconnu
  Alors la réponse est 404

Scénario : pas de prix courant
  Étant donné une ware sans prix
  Quand je demande son prix courant
  Alors la réponse indique l'absence de prix courant (forme exacte fixée dans le contrat d'API)

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Écran (FLEET-024).
- Prix par faction (écarté pour l'instant, SPEC §1.11).
- Prix des matériaux (SPEC §8, Q16).
- Prix d'un vaisseau configuré (SPEC §8, Q3, plus tard).
- Conversion de devises, remises selon la réputation.
