# VetCare

Application web de gestion pour une clinique vétérinaire, construite avec le squelette [Flight PHP](https://docs.flightphp.com).

Le projet permet de gérer les clients, les animaux, les produits et les commandes, avec authentification, rôles utilisateurs et tableau de bord.

---

## Fonctionnalités principales

- Authentification : inscription, connexion, déconnexion, mot de passe oublié/réinitialisation, profil
- Rôles : `utilisateur`, `gestionnaire`, `admin` (avec contrôle d'accès sur les routes sensibles)
- Clients : liste paginée/recherchable/triable, détail, création, modification, suppression (selon droits)
- Animaux : liste paginée/recherchable/triable, suppression logique/définitive selon droits
- Produits : liste paginée avec recherche/tri/filtre catégorie, fiche détail produit et ajout au panier
- Boutique : panier de session, modification des quantités et commande publique avec coordonnées de livraison
- Commandes : liste paginée avec recherche/tri/filtre statut, création de commande, suppression selon droits
- Dashboard admin : indicateurs et graphique de chiffre d'affaires sur période
- Consultation publique : formulaire de demande de consultation
- Interface Twig avec CSS externe (`public/assets/css/app.css`)

---

## Prérequis

- PHP 8.1+ (recommandé)
- Composer
- Extensions PHP : `ext-json`, `ext-pdo`, `pdo_sqlite` (par défaut)

---

## Installation

```bash
git clone https://github.com/h4rena/Vetcare.git
cd Vetcare
composer install
```

Si les fichiers locaux n'existent pas encore :

```bash
cp app/config/config_sample.php app/config/config.php
cp .env.example .env
```

Le script `post-create-project-cmd` de Composer crée aussi `config.php`, `.env` (si absent), `.runway-config.json` et les dossiers de cache/log lors d'une installation via `composer create-project`.

---

## Configuration

Le projet utilise 3 niveaux de configuration :

1. `.env` : secrets et réglages locaux (non versionné)
2. `app/config/config.php` : valeurs par défaut (littérales)
3. Bootstrap : les variables d'environnement mappées écrasent la config fichier

Exemple SQLite (par défaut) dans `.env` :

```env
APP_ENV=development
APP_DEBUG=1
FLIGHT_BASE_URL=/

DB_DRIVER=sqlite
DB_SQLITE_PATH=database/veto.db
```

Notes :
- Ne pas mettre de `$_ENV[...]` dans `app/config/config.php` (Runway réécrit ce fichier).
- Le dossier/fichier SQLite doit être accessible en écriture.

---

## Base de données (SQLite)

Appliquer les migrations :

```bash
php runway migrate
```

Les migrations SQL sont dans `migrations/` (`*.sql` pour SQLite, `*.mysql.sql` pour MySQL).

Des copies de référence sont aussi présentes :
- `migrations/schema.sql`
- `migrations/seed.sql`

---

## Lancement

### Serveur PHP local

```bash
composer start
# puis ouvrir http://localhost:8000
```

### Docker

```bash
docker compose up -d
# puis ouvrir http://localhost:8080
```

### Vagrant

```bash
vagrant up
# puis ouvrir http://localhost:8000
```

---

## Comptes / rôles (démo)

Aucun compte de démonstration avec mot de passe n'est fourni dans le dépôt (les mots de passe ne sont jamais stockés en clair).

Comptes de démonstration (après seed/migrations) : à créer localement via `/inscription`, puis promotion admin si besoin.

Pour créer le premier administrateur :

1. Lancer l'application
2. Créer un compte via `/inscription`
3. Promouvoir ce compte en admin :

```bash
php runway admin:initialize email@example.com
```

La commande refuse de promouvoir un compte si un administrateur existe déjà.

Rôles actuels (résumé) :
- `utilisateur` : accès connecté de base (profil) ; accès aux fonctionnalités protégées après vérification de l'e-mail
- `gestionnaire` : gestion clients/commandes/animaux/consultations (selon routes)
- `admin` : accès administration (dashboard, utilisateurs, journal d'audit, suppressions sensibles)

### E-mails (mot de passe oublié / vérification)

En développement, aucun envoi d'e-mail réel n'est configuré : les liens de réinitialisation et de vérification sont affichés dans l'interface (message flash) après la demande. En production, ces liens doivent être envoyés par e-mail et ne pas être affichés.

---

## Pages utiles

- `/` : accueil
- `/connexion` : connexion
- `/inscription` : inscription
- `/consultations` : demande de consultation (public)
- `/clients` : liste clients (gestionnaire/admin)
- `/produits` : liste produits
- `/panier` : panier et validation de commande (compte non obligatoire)
- `/commandes` : liste commandes (gestionnaire/admin)
- `/animaux` : liste animaux (utilisateur/gestionnaire/admin)
- `/dashboard` : tableau de bord (admin)
- `/utilisateurs` : gestion des rôles (admin)
- `/profil` : profil utilisateur connecté

### Boutique et commandes clients

Les produits peuvent être ajoutés au panier sans compte. À la validation, un client renseigne son nom, son e-mail, son téléphone et son adresse. Un utilisateur connecté retrouve son nom et son e-mail de compte ainsi que les coordonnées d’une fiche client déjà liée; il peut compléter les coordonnées de livraison lors de sa commande. La commande est transmise à la clinique avec le statut « en cours »; le paiement est organisé ensuite avec la clinique, aucun paiement en ligne n’étant configuré.

---

## Commandes utiles

| Commande | Description |
|---|---|
| `composer start` | Lance le serveur PHP local sur `http://localhost:8000` |
| `composer test` | Lance les tests PHPUnit |
| `composer analyse` | Lance PHPStan (niveau 8) |
| `composer check` | Lance les tests puis PHPStan |
| `php runway migrate` | Applique les migrations SQL |
| `php runway admin:initialize <email>` | Promeut un compte existant en premier administrateur |
| `php runway config:get` | Affiche la configuration fichier |
| `php runway config:set key value` | Modifie une valeur dans `app/config/config.php` |
| `php runway --help` | Liste les commandes Runway disponibles |

---

## Structure du projet (résumé)

```text
app/
  config/        bootstrap, routes, services, config
  Controller/    contrôleurs (auth, clients, animaux, produits, commandes...)
  Model/         accès données / logique métier
  Middleware/    sécurité / contrôle d'accès
  Utils/         helpers (Config, Env, ListQuery, Paginator...)
  views/         templates Twig
  commands/      commandes Runway
public/          point d'entrée web + assets (CSS/JS/images)
migrations/      migrations SQL
tests/           tests PHPUnit
```

---

## Développement / conventions

- Suivre les conventions du squelette FlightPHP (voir `AGENTS.md` à la racine et dans les sous-dossiers).
- Ne pas utiliser `Flight::` ni `$_ENV` dans les classes applicatives (controllers/models/middleware).
- Utiliser Twig pour les vues et placer le CSS dans `public/assets/css/`.
- Après modification du code applicatif, exécuter :

```bash
composer check
```

---

## Sécurité

Voir `SECURITY.md` pour les règles de sécurité (secrets, en-têtes, validation, signalement).

---

## Licence

MIT — voir [LICENSE](LICENSE).
