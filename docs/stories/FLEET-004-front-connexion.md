# FLEET-004 — Front : connexion, déconnexion et client API

Statut : prête
Priorité : haute
Périmètre : front

## Contexte
Le front ne contient que la page de démo Vite. La lecture du référentiel est réservée aux
utilisateurs connectés (SPEC §4) : aucun écran n'est utilisable sans connexion. L'API délivre un
jeton JWT valable 1 heure via `POST /api/auth`. Cette story pose aussi le client HTTP typé utilisé
par tous les écrans.

## Récit
En tant qu'utilisateur du back-office, je veux me connecter avec mon email et mon mot de passe
afin d'accéder au référentiel, et me déconnecter quand j'ai terminé.

## Règles métier
- La page de démo Vite est supprimée.
- Page de connexion à l'adresse `/connexion` : champs « Email » et « Mot de passe », bouton
  « Se connecter ».
- Toute page autre que `/connexion` exige d'être connecté : un visiteur non connecté est redirigé
  vers `/connexion`, puis renvoyé vers la page demandée après connexion.
- Après connexion, le front charge le profil et les permissions de l'utilisateur (FLEET-003).
- La session survit à un rechargement de la page tant que le jeton est valide.
- Déconnexion : le jeton et le profil sont oubliés, retour à `/connexion`.
- Quand l'API répond 401 à une requête (jeton expiré ou invalide), l'utilisateur est déconnecté
  et redirigé vers `/connexion` avec le message « Votre session a expiré, veuillez vous reconnecter. »
- Tous les appels à l'API passent par un client unique, qui ajoute le jeton et dont les types
  reflètent les contrats d'API des stories. L'URL de l'API vient de `VITE_API_URL`.

Validation du formulaire (avant tout appel à l'API) :
- Email obligatoire et au format email : « Saisissez une adresse email valide. »
- Mot de passe obligatoire : « Saisissez votre mot de passe. »

## Permissions
Aucune permission requise pour se connecter.

## Critères d'acceptation
Scénario : connexion réussie
  Étant donné un compte `admin@example.com` / `motdepasse123`
  Quand je saisis ces identifiants sur `/connexion` et clique sur « Se connecter »
  Alors j'arrive sur la page d'accueil `/`
  Et mon email est affiché dans l'en-tête

Scénario : identifiants incorrects
  Quand je saisis un mot de passe faux et clique sur « Se connecter »
  Alors je reste sur `/connexion`
  Et le message « Email ou mot de passe incorrect. » est affiché
  Et le champ mot de passe est vidé

Scénario : formulaire invalide
  Quand je clique sur « Se connecter » avec un email « abc » et un mot de passe vide
  Alors les messages « Saisissez une adresse email valide. » et « Saisissez votre mot de passe. » sont affichés
  Et aucune requête n'est envoyée à l'API

Scénario : API injoignable
  Étant donné l'API arrêtée
  Quand je tente de me connecter
  Alors le message « Le serveur est injoignable, réessayez plus tard. » est affiché

Scénario : bouton désactivé pendant l'envoi
  Quand je clique sur « Se connecter »
  Alors le bouton est désactivé jusqu'à la réponse de l'API (pas de double envoi)

Scénario : accès à une page protégée sans être connecté
  Étant donné que je ne suis pas connecté
  Quand j'ouvre `/races`
  Alors je suis redirigé vers `/connexion`
  Et après connexion réussie j'arrive sur `/races`

Scénario : rechargement de la page
  Étant donné que je suis connecté
  Quand je recharge la page
  Alors je suis toujours connecté

Scénario : déconnexion
  Étant donné que je suis connecté
  Quand je clique sur « Se déconnecter »
  Alors j'arrive sur `/connexion`
  Et l'ouverture de `/` me redirige vers `/connexion`

Scénario : session expirée
  Étant donné que je suis connecté avec un jeton expiré
  Quand une page appelle l'API et reçoit une réponse 401
  Alors j'arrive sur `/connexion` avec le message « Votre session a expiré, veuillez vous reconnecter. »

Scénario : déjà connecté
  Étant donné que je suis connecté
  Quand j'ouvre `/connexion`
  Alors je suis redirigé vers `/`

## Contrat d'API
Utilise `POST /api/auth` (existant) et le profil de FLEET-003.

## Hors périmètre
- Création de compte depuis le front, mot de passe oublié.
- Rafraîchissement automatique du jeton.
- Layout, menu et contrôle des permissions dans les écrans (FLEET-005).
