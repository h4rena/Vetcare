# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `...` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | h4rena |
| ETU 1 (numéro étudiant du membre 1) | ETU003958 |
| Membre 2 (nom, prénom) | Panini-Tacos |
| ETU 2 (numéro étudiant du membre 2) | ETU003945 |
| Contexte choisi (gargote, papeterie, autre) | Clinique veterinaire |
| Nom du projet | VetCare |
| Adresse du dépôt Git | https://github.com/h4rena/Vetcare |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier "Hello" avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 08/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 08/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 08/12/2026 |
| 7 | Authentification et rôles | Terminé | 09/12/2026 |
| 8 | Maquettes et retours visuels | En cours | ... |
| 9 | Jalon de fin de séance | En cours | ... |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Nous avons choisi le contexte (clinique vétérinaire) et le nom du projet ensemble. h4rena (ETU003958) a créé le dépôt GitHub et le `.gitignore`. Panini-Tacos (ETU003945) a rejoint le dépôt. Nous avons fixé des règles simples : une branche par tâche, des commits clairs, puis fusion.

**Difficultés rencontrées :** Il fallait se mettre d'accord sur l'usage de Git. Solution : travailler sur des branches séparées et faire des commits réguliers.

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.5.13)
- [x] Composer installé (version : 2.11.2)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Vérifier que les outils PHP sont bien installés, surtout `pdo_sqlite`. Solution : tester avec `php -v`, `composer --version` et `php -m`.

---

## Étape 3 : Premier "Hello" avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : ~~minimal~~ / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
Le navigateur envoie une requête à `public/index.php` qui démarre l'application.
Flight lit la route dans `app/config/routes.php` et appelle le contrôleur.
Le contrôleur renvoie une page Twig (ou du JSON) au navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter la page d'accueil | x | x | x | x |
| Créer un compte | x | . | . | . |
| Se connecter / se déconnecter | x | x | x | x |
| Modifier son mot de passe | . | x | x | x |
| Demander une réinitialisation de mot de passe | x | x | x | x |
| Consulter la liste des clients / produits / commandes | . | x (animaux/produits selon page) | x | x |
| Créer ou modifier un compte utilisateur | . | . | . | x |
| Attribuer ou modifier un rôle | . | . | . | x |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Que désigne une route ? | Une route relie une URL et une méthode HTTP (GET/POST) à un code à exécuter. Quand l'URL correspond, Flight appelle le bon contrôleur. Exemple : `/clients` appelle `CustomerController::index`. | Docs FlightPHP (Routing) |
| Comment traiter une adresse inexistante ? | Si aucune route ne correspond, le serveur doit renvoyer une réponse 404. Dans Flight on utilise `map('notFound', ...)` pour afficher une page 404 claire avec un lien vers l'accueil. | Docs FlightPHP (Error handling / Routing) |
| Pagination côté client ou côté serveur ? | Côté serveur : on ne charge qu'une page avec `LIMIT/OFFSET` et un `COUNT(*)`. C'est plus rapide quand les données augmentent. Le côté client charge tout puis découpe, ce qui devient lourd. | Docs SQLite (LIMIT/OFFSET) |
| Comment trier et filtrer sans tout charger ? | On envoie les critères dans l'URL (`q`, `sort`, `dir`, filtres, `page`). Le code valide les valeurs puis fait une requête SQL avec `WHERE`, `ORDER BY` et `LIMIT/OFFSET`. Les valeurs passent en paramètres préparés et les colonnes de tri passent par une liste autorisée. | Docs FlightPHP + PDO prepare |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit (`migrations/schema.sql`, copie de `migrations/table-07-12-26.sql`)
- [x] Fichier `seed.sql` avec des données de démonstration (`migrations/seed.sql`, copie de `migrations/data-07-12-26.sql`)
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**
Entités : role, user, customer, race, type_animal, animal, animal_customer, category, product, orders, order_line, password_reset (et consultation ajoutée ensuite par migration). Chaque table a une clé primaire `id` auto incrémentée. Les relations utilisent des clés étrangères (ex: `user.role_id -> role.id`, `orders.id_customer -> customer.id`, `order_line.id_order/id_product`). Contraintes utiles : `user.email` unique, `orders.status` limité par CHECK, `animal.sexe` limité à M/F. La suppression logique (`deleted_at`) a été ajoutée ensuite pour client, animal et commande (voir niveau 2).

**Difficultés rencontrées :** Bien définir les relations entre les tables (client, animal, commande, produit). Solution : partir du cahier des charges et écrire le schéma SQL avant le code. Le schéma dessiné (image) reste à ajouter au dépôt.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 08/12/2026 | les deux |
| Pagination | [x] | 08/12/2026 | les deux |
| Détail | [x] | 08/12/2026 | les deux |
| Page 404 pour un identifiant inexistant | [x] | 08/12/2026 | les deux |
| Formulaire de création avec validation côté serveur | [x] | 08/12/2026 | les deux |
| Modification | [x] | 08/12/2026 | les deux |
| Suppression avec confirmation | [x] | 08/12/2026 | les deux |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**
Le code suit le squelette Flight : route dans `app/config/routes.php`, contrôleur dans `app/Controller`, modèle dans `app/Model`, vue Twig dans `app/views`. Les listes (clients/produits/commandes/animaux) utilisent `ListQuery` et `Paginator` (code réutilisable) pour la recherche, le tri, les filtres et la pagination. Les requêtes SQL utilisent des paramètres préparés et une liste blanche pour les colonnes de tri. Les erreurs 404 passent par le handler `notFound` de Flight avec une page Twig. Les formulaires client utilisent un jeton CSRF, une validation serveur et une redirection après POST.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 08/12/2026 | les deux |
| Connexion avec mot de passe haché | [x] | 08/12/2026 | les deux |
| Déconnexion | [x] | 08/12/2026 | les deux |
| Protection des pages selon le rôle | [x] | 09/12/2026 | les deux |
| Contrôle des droits sur chaque route | [x] | 09/12/2026 | 3945 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**
Tests réalisés : accès à une URL inconnue (`/page-inconnue`) -> page 404. Accès à `/clients/999999` (id inexistant) -> page 404. Connexion avec mauvais mot de passe -> message d'erreur, pas de connexion. Les middlewares de rôle bloquent les routes réservées (403) et relisent le rôle en base. Reste à vérifier/couvrir toutes les routes sensibles (ex: pages produits actuellement accessibles sans middleware de rôle).

---

## Étape 8 : Maquettes et retours visuels

- [] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État "liste vide" présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Interface inspirée d'un site de clinique vétérinaire, adaptée à un outil de gestion. Layout Twig commun avec CSS externe (`public/assets/css/app.css`), fond clair, cartes blanches, couleur principale verte, boutons primaires/secondaires, tableaux et formulaires homogènes. Les formulaires affichent des messages flash (succès/erreur) et les listes affichent un message quand il n'y a aucun résultat. Le bouton de soumission passe en état de chargement (`data-loading` / JS).

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée à partir des scripts
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit :** `7e59320` (dernier commit visible localement ; des modifications non commitées existent dans le dépôt de travail).

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | 4h | Mise en place du dépôt, installation FlightPHP/squelette, base SQLite et scripts SQL | Authentification et premières pages métier | Configuration Git au début |
| 08/12/2026 | 4h | Auth (inscription/connexion/déconnexion/reset), vues Twig, navigation + 404, listes clients/produits/commandes avec pagination/tri/recherche/filtres, CRUD client | Protection par rôle complète, maquettes, schéma dessiné | Erreur Tracy due à un espace avant `<?php` dans config |
| 11/12/2026 | 3h | Nouveau design VetCare (layout, accueil, auth, listes, dashboard) avec CSS externe dans `public/assets/css/app.css` | Contrôle des droits sur toutes les routes, maquettes image, tests utilisateur | Adapter le design sans casser les vues existantes |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU003958) | Création du dépôt, configuration du projet, base SQLite, routes/vues, listes et pagination, refonte design |
| Membre 2 (ETU003945) | Cahier des charges, modèle de données, tests fonctionnels, vérification des pages et des scénarios |

---

## Bilan du binôme

**Points réussis :** Le squelette Flight fonctionne, la base SQLite est en place, l'authentification de base marche, et les listes clients/produits/commandes/animaux affichent les données avec pagination/recherche/tri/filtres. Le CRUD client est disponible et l'interface a un design cohérent.

**Difficultés principales du projet :** Comprendre la structure du squelette (bootstrap, services, DI) et respecter les conventions du projet. Quelques erreurs de config (fichier config.php manquant, whitespace avant PHP) ont bloqué le démarrage.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route relie une URL à un contrôleur. Les données d'un formulaire passent en GET/POST et doivent être validées côté serveur. L'accès à la base se fait avec PDO/SimplePdo et des requêtes préparées.

**Points à reprendre avec l'enseignant :** Contrôle des droits sur toutes les routes sensibles, protection CSRF sur tous les formulaires sensibles, et bonnes pratiques de validation/UX (erreur près du champ, conservation de saisie partout).
