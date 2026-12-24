# FLEET-019 — Mods d'équipement : API

Statut : prête
Priorité : moyenne
Périmètre : back

## Contexte
SPEC §1.8 : améliorations appliquées à une arme / tourelle, un moteur, un bouclier ou au vaisseau
(coque), avec une qualité (basique, avancée, exceptionnelle), un effet principal avec une plage de
valeurs (min / max) et éventuellement des effets secondaires (bonus ou malus). Dans le jeu, la
valeur est tirée au hasard dans la plage à la fabrication : le référentiel ne décrit que les
plages. MODEL : `mod` hérite de `ware` (cible, qualité), `mod_effect` porte les effets.
Décisions SPEC §1.8 (ex-question n° 10) : un effet principal exactement, 0 à n effets
secondaires, valeurs en multiplicateur, seule contrainte de compatibilité = la cible, liste
fermée des caractéristiques par cible.

## Récit
En tant que gestionnaire du référentiel, je veux décrire les mods et leurs effets afin que le
catalogue présente les améliorations disponibles et leurs plages de valeurs.

## Règles métier
- Règles communes des wares (FLEET-009) : code unique parmi toutes les wares, non modifiable ; nom
  obligatoire, 120 caractères maximum. Pas de race conceptrice.
- `target` : obligatoire, `weapon` (arme et tourelle), `engine`, `shield` ou `ship` (coque).
  **Non modifiable** après création (elle conditionne les effets) : une valeur différente envoyée
  en modification est ignorée.
- `quality` : obligatoire, `basic`, `advanced` ou `exceptional`.
- `effects` : liste d'effets, saisie et remplacée avec le mod. Chaque effet a :
  - `stat` : caractéristique modifiée, obligatoire, dans la liste autorisée **pour la cible** :
    | Cible    | Caractéristiques autorisées                                       |
    |----------|-------------------------------------------------------------------|
    | `weapon` | `damage`, `fire_rate`, `range`, `heat`, `projectile_speed`        |
    | `engine` | `thrust`, `travel_speed`, `acceleration`                          |
    | `shield` | `capacity`, `recharge_rate`, `recharge_delay`                     |
    | `ship`   | `hull`, `mass`, `drag`, `cargo_capacity`                          |
  - `minValue`, `maxValue` : nombres décimaux **> 0**, exprimés en multiplicateur (1.05 = +5 %,
    0.90 = −10 %), avec `minValue` ≤ `maxValue` ;
  - `primary` : booléen.
- **Exactement un effet principal** par mod : 0 ou 2 effets principaux et plus sont refusés (422,
  « Un mod doit avoir exactement un effet principal. »). Un mod a donc au moins un effet.
- 0 à n effets secondaires.
- Une même caractéristique au plus une fois par mod (422, « Cette caractéristique est déjà utilisée. »).
- Aucune autre contrainte de compatibilité que la cible (pas de taille, pas de famille d'arme).
- Modifiables : nom, qualité, effets.
- Liste triée par code, 30 par page, filtrable par cible et qualité.
- Section « Vendu par » (FLEET-012) applicable. Supprimer un mod supprime ses effets et ses liens
  de disponibilité (SPEC §1.13).

## Permissions
- `ROLE_PERMISSION_MOD_READ` → `ROLE_USER`
- `ROLE_PERMISSION_MOD_WRITE` → `ROLE_CATALOG_MANAGER` (hérité par `ROLE_ADMIN`)

## Critères d'acceptation
Scénario : création
  Quand un `ROLE_CATALOG_MANAGER` crée le mod `mod_weapon_damage_01_mk1` « Mod dégâts basique » :
    target weapon, quality basic, effets : [stat damage, 1.05 – 1.20, principal]
  Alors la réponse est 201 et renvoie le mod avec son effet

Scénario : effets secondaires dont un malus
  Quand je crée un mod weapon avec l'effet principal damage 1.05 – 1.20 et les effets secondaires
    fire_rate 1.02 – 1.10 et heat 0.80 – 0.95
  Alors la réponse est 201 et les 3 effets sont renvoyés

Scénario : droits
  | Requête                              | Utilisateur | Attendu |
  |--------------------------------------|-------------|---------|
  | liste, détail                        | anonyme     | 401     |
  | liste, détail                        | ROLE_USER   | 200     |
  | création, modification, suppression  | ROLE_USER   | 403     |
  | création, modification, suppression  | ROLE_CATALOG_MANAGER | 201 / 200 / 204 |

Scénario : données invalides (422)
  | Donnée                                                   | Champ en erreur | Message |
  |----------------------------------------------------------|-----------------|---------|
  | target « hull »                                          | target          | —       |
  | quality « legendary »                                    | quality         | —       |
  | effet avec minValue 1.3 et maxValue 1.1                  | effects         | « Le minimum doit être inférieur ou égal au maximum. » |
  | effet avec minValue 0 ou négative                        | effects         | —       |
  | stat `thrust` sur un mod de cible weapon                 | effects         | —       |
  | liste d'effets vide                                      | effects         | « Un mod doit avoir exactement un effet principal. » |
  | 2 effets, aucun principal                                | effects         | « Un mod doit avoir exactement un effet principal. » |
  | 2 effets principaux                                      | effects         | « Un mod doit avoir exactement un effet principal. » |
  | 2 effets sur la même stat `damage`                       | effects         | « Cette caractéristique est déjà utilisée. » |

Scénario : code déjà utilisé par une ware
  Étant donné le moteur `engine_arg_m_allround_01_mk1`
  Quand je crée un mod avec ce code
  Alors la réponse est 409

Scénario : modification des effets
  Étant donné le mod `mod_weapon_damage_01_mk1` avec 1 effet
  Quand un `ROLE_CATALOG_MANAGER` remplace la liste des effets par [range 1.10 – 1.30, principal]
  Alors la réponse est 200 et seul ce nouvel effet est renvoyé

Scénario : la cible n'est pas modifiable
  Quand une modification du mod weapon envoie `target` = engine
  Alors la cible reste weapon

Scénario : filtres
  Étant donné 2 mods weapon basic et 1 mod engine basic
  Quand je filtre sur target weapon
  Alors je reçois exactement les 2 mods weapon

Scénario : suppression
  Quand un `ROLE_CATALOG_MANAGER` supprime un mod
  Alors la réponse est 204 et sa lecture renvoie ensuite 404

## Contrat d'API
(rempli par dev-back)

## Hors périmètre
- Écran (FLEET-020).
- Recette de fabrication du mod (FLEET-022).
- Valeur tirée d'un mod réellement fabriqué (configuration, plus tard).
- Contraintes de compatibilité par taille ou famille d'arme.
- Peintures (mods esthétiques).
