# 9rib Lik — fermes, produits et comptes utilisateurs (PHP MVC)

Application PHP MVC (PDO, sessions, rôles `user` / `admin`) qui regroupe :

- **Connexion** avec lien « mot de passe oublié » et lien vers l'inscription ;
- **Inscription** avec choix du type de compte (**Consommateur** ou **Producteur**), puis retour à la connexion ;
- **Profil utilisateur** : informations, type de compte, mot de passe, langue, notifications, photo ;
- **Tableau de bord administrateur** : statistiques, accès rapides, recommandations de stock, dernières inscriptions ;
- **Gestion admin** des fermes, des produits et des **utilisateurs** (recherche, filtre, tri, pagination) ;
- **Blocage de comptes** : un administrateur ne supprime plus les comptes, il les bloque ou les débloque ;
- **Assistant virtuel** : réponses locales sur les produits, fermes, compte et sécurité ;
- **Recommandations de réapprovisionnement** : analyse automatique des produits sous le seuil de stock.

## Fonctionnalités ajoutées

| Fonctionnalité | Description |
| --- | --- |
| Blocage / déblocage | Le statut `actif` / `bloque` remplace la suppression. Un compte bloqué ne peut plus se connecter, réinitialiser son mot de passe, et perd immédiatement sa session en cours. Un admin ne peut ni se bloquer lui-même ni bloquer un autre admin. |
| Assistant virtuel | Bouton flottant sur les pages publiques. Moteur à règles **local** (aucun service externe, aucune donnée envoyée) : produits et prix, fermes, inscription, mot de passe oublié, sécurité. Limité à 20 messages / 10 min par session. |
| Recommandations de stock | Le tableau de bord liste les produits sous 50 unités et propose une quantité pour revenir à 100 (minimum 50), avec un lien direct vers le produit. |
| Reconnaissance faciale (option) | Connexion par la caméra, à activer depuis le profil avec consentement. Les modèles (face-api.js + poids) sont servis **localement** ; aucune image n'est envoyée ni stockée, seul un descripteur de 128 nombres est conservé dans la table `visages`. Le mot de passe reste toujours disponible. |

## Module Solidarité et dons

Intégré à l'espace utilisateur existant (onglets internes, sans deuxième page User) et au backoffice.

| Espace | Fonctionnalités |
| --- | --- |
| Utilisateur | Onglets **Mon profil / Solidarité et Dons / Mes dons**. Liste des associations en cartes (image, nom, description, domaine), recherche et filtre par domaine, page détail, formulaire de don (nom et email préremplis), suivi du statut dans « Mes dons ». |
| Administrateur | Rubriques **Associations** et **Dons** dans la barre latérale : CRUD complet des associations avec upload d'image, liste de tous les dons, recherche et filtres (type, statut, association), informations des donneurs, changement de statut (En attente / Accepté / Refusé). |

- Tables : `association` (`id_association` PK) et `don` (`id_don` PK, `id_association` FK, `id_utilisateur` nullable pour relier le don au compte connecté).
- Un don est créé avec le statut `en_attente` ; seul un administrateur peut le faire passer à `accepte` ou `refuse`.
- Toutes les actions sont protégées par le rôle (`requireRole('admin')`) et par un jeton CSRF ; les images (JPG/PNG/WebP, 2 Mo maximum) sont vérifiées avec `getimagesize`.

## Connexion par visage (optionnelle)

- Activation : **Mon profil > Connexion par visage**, case de consentement puis capture de 3 échantillons.
- Le navigateur exécute la détection et ne transmet que le descripteur mathématique ; le serveur compare ce descripteur aux visages enregistrés (distance euclidienne, seuil 0.5).
- Réservée aux comptes `user` actifs : un admin ne peut pas l'activer, un compte bloqué est ignoré.
- Désactivation immédiate possible dans le profil (suppression du descripteur, cascade si le compte est supprimé).
- 5 échecs maximum par IP sur 15 minutes. Si la caméra est refusée ou absente, un message clair s'affiche et la connexion par mot de passe reste intacte.
- Les fichiers sont servis par l'application : `assets/js/face-api.min.js` et `assets/models/face-api/` (aucun CDN au moment de l'utilisation).

## Parcours après connexion

| Compte | Destination |
| --- | --- |
| Consommateur / Producteur | `index.php?action=profile` (Mon profil) |
| Administrateur | `index.php?action=admin_dashboard` (tableau de bord) |

Le lien **Mon profil** est présent dans la barre latérale du backoffice et dans la navigation du site.

## Installation (XAMPP)

1. Copier le dossier du projet dans `C:\xampp\htdocs\` (par exemple sous le nom `9rib - Lik`).
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. phpMyAdmin > onglet **SQL** > importer `database.sql` > Exécuter.
   - Le script crée la base `gestion_projet` si besoin, ajoute les colonnes manquantes
     (`role`, `type_user`, `statut`, `photo`, `langue`, notifications), crée les tables
     `tentatives_connexion`, `password_resets` et `visages`, et peut être relancé sans perte de données.
4. Vérifier les accès MySQL dans `config/database.php` (`root`, mot de passe vide par défaut).
5. Ouvrir http://localhost/9rib%20-%20Lik/index.php (ou le nom du dossier choisi).

## Comptes de test

- **Admin** : `admin@ferme.tn` / `Admin@1234`
- **Utilisateur** : créer un compte via « Créer un compte » (rôle `user` forcé).

Le mot de passe doit contenir **8 à 72 caractères, avec au moins une lettre et un chiffre**
(cette règle s'applique à l'inscription, à la réinitialisation et au changement de mot de passe).

## Mot de passe oublié en local

Aucun serveur SMTP n'est configuré sous XAMPP : `mail()` ne délivre pas les messages.
En mode local (`APP_DEBUG = true` dans `config/app.php`), le lien de réinitialisation est donc
affiché directement sur la page après la demande. En production, passer `APP_DEBUG` à `false`
et configurer un vrai envoi d'emails.

## Structure MVC

- `models/` : `UserModel`, `FermeModel`, `ProduitModel`, `AssociationModel`, `DonModel` (attributs privés + getters/setters)
- `controllers/` : `AuthController` (auth + rôles + reset + tentatives), `ProfileController`,
  `UserController` (admin utilisateurs + blocage), `FermeController`, `ProduitController`,
  `AssociationController` (associations + images), `DonController` (dons + statuts),
  `AssistantController` (assistant local), `FaceController` (descripteurs + connexion faciale)
- `views/` : HTML uniquement (`layout.php` front, `layout_admin.php` back, `admin/dashboard.php`,
  `front/associations.php`, `front/don_form.php`, `front/mes_dons.php`, etc.)
- `assets/` : CSS/JS, dont `face-api.min.js`, `face.js`, `face.css` et les modèles locaux `models/face-api/`
- `index.php` : point d'entrée unique (`?action=...`)

## Sécurité

- Requêtes préparées (PDO) et échappement `htmlspecialchars` de toutes les sorties.
- Mots de passe hachés (`password_hash` / `password_verify`) ; re-hachage automatique si l'algorithme évolue.
- Jeton CSRF sur tous les formulaires sensibles.
- Sessions : identifiant renouvelé à la connexion, cookie HttpOnly + SameSite Lax, `Secure` automatique en HTTPS, expiration après 30 min d'inactivité.
- Limitation de la force brute : **5 tentatives échouées max par email + IP sur 15 minutes** (table `tentatives_connexion`).
- Blocage : un compte bloqué ne peut plus se connecter, demander un lien de réinitialisation, ou continuer à utiliser une session déjà ouverte.
- Contrôle de rôle sur chaque page admin ; un admin ne peut bloquer ni son propre compte ni un autre admin.
- En-têtes : CSP, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, COOP, HSTS en HTTPS.
- Téléversement d'avatar limité aux images JPG/PNG/WebP de 2 Mo maximum (type vérifié par `getimagesize`).
- L'assistant virtuel ne transmet aucune donnée à l'extérieur et limite le nombre de messages par session.
- Reconnaissance faciale : opt-in avec consentement, traitement local dans le navigateur, aucune image transmise ; seul un descripteur de 128 nombres est stocké (`visages`), supprimable depuis le profil. Limitation à 5 échecs / 15 min par IP, comptes bloqués exclus, politique caméra restreinte à `self`.

## Email de réinitialisation (Brevo), reCAPTCHA et mode sombre

**Configuration** : copier `config/secrets.example.php` en `config/secrets.php` (ignoré par git) et renseigner :

| Clé | Rôle |
| --- | --- |
| `brevo_api_key` | clé API Brevo (Brevo > SMTP & API > API Keys) |
| `mail_from_email` / `mail_from_name` | expéditeur, **doit être validé dans Brevo** (Senders, domains & dedicated IPs) |
| `recaptcha_site_key` / `recaptcha_secret_key` | clés reCAPTCHA v2 « case à cocher » ; vides = captcha désactivé |
| `app_url` | URL publique du site (obligatoire en production pour les liens des emails) |

**Flux « mot de passe oublié »** : formulaire (CSRF + captcha) → jeton aléatoire de 32 octets, seul son hash SHA-256 est stocké (`password_resets`, validité 1 h, 1 demande/minute/adresse) → email Brevo contenant le lien `reset_password&token=…` → nouveau mot de passe → jeton supprimé. La réponse est identique que l'adresse existe ou non.

**reCAPTCHA** : présent sur connexion, inscription et mot de passe oublié ; la vérification se fait côté serveur (`services/Captcha.php`). La CSP de `index.php` autorise uniquement les domaines `google.com/recaptcha` et `gstatic.com/recaptcha`.

**Mode sombre** : bouton ☾/☀ dans la barre de navigation et le backoffice ; choix mémorisé dans le navigateur (`localStorage`), thème du système par défaut. Styles dans `assets/css/theme.css`.
