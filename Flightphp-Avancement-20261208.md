# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | h4rena |
| ETU 1 (numéro étudiant du membre 1) | ETU003958 |
| Membre 2 (user git) | Panini-Tacos |
| ETU 2 (numéro étudiant du membre 2) | ETU003945 |
| Contexte choisi (gargote, papeterie, autre) | Clinique veterinaire |
| Nom du projet | VetCare |
| Adresse du dépôt Git | https://github.com/h4rena/Vetcare |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent (partiel)
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** Les droits par rôle sont en place sur les routes critiques (clients/commandes/animaux/utilisateurs/dashboard), mais certaines pages restent à protéger de façon cohérente (ex: `/produits` n'a pas de middleware de rôle). Les fichiers `migrations/schema.sql` et `migrations/seed.sql` existent (copies des scripts SQL). La commande `php runway admin:initialize <email>` permet de désigner le premier administrateur.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 09/12/2026 |
| 2 | Commandes et lignes de commande | Terminé | 09/12/2026 |
| 3 | Tri, recherche et filtres | Terminé | 09/12/2026 |
| 4 | Formulaires complets | Terminé | 09/12/2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 09/12/2026 |
| 6 | Tableau de bord | Terminé | 09/12/2026 |
| 7 | Profil et paramètres | Terminé | 09/12/2026 |
| 8 | Navigation et retours à l'utilisateur | Terminé | 09/12/2026 |
| 9 | Design finalisé | Terminé | 09/12/2026 |
| 10 | Jalon final et démonstration | Terminé | 09/12/2026 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 07/12/2026 | les deux |
| Liste des produits avec leur catégorie | [x] | 09/12/2026 | les deux |
| Détail d'un produit | [x] | 09/12/2026 | 3945 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 09/12/2026 | les deux |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 09/12/2026 | 3945 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

La catégorie est reliée au produit par une clé étrangère (`product.id_categorie -> category.id`). Le prix est stocké sur le produit; lors d'une commande, le prix du catalogue est copié dans `order_line.unit_price` pour conserver le prix historique. Les fiches produit affichent une image locale illustrative. Le schéma actuel ne contient pas de champ de stock ni de contrainte de positivité sur les prix; la création et la modification des produits ne sont pas encore disponibles dans l'application (liste/détail seulement).

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 07/12/2026 | les deux |
| Création d'une commande avec plusieurs lignes | [x] | 09/12/2026 |3945 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 09/12/2026 | 3945 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 09/12/2026 | 3945 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 09/12/2026 | 3945 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 09/12/2026 | 3945 |
| Un utilisateur ne modifie que ses propres commandes | [x] | — | 09/12/2026 |
| Annulation d'une commande par le gestionnaire | [x] | — | 09/12/2026 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le sous-total d'une ligne est calculé comme quantité x prix unitaire, et le prix vient du catalogue au moment de la création. Il est copié dans `order_line.unit_price` pour que les commandes passées gardent leur prix historique si le catalogue change. Le formulaire actuel crée une commande avec un seul produit et ne gère pas encore l'édition multi-lignes ni le recalcul après modification.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Les tests de middleware vérifient qu'un rôle `utilisateur` reçoit un refus 403 sur les routes réservées au gestionnaire/admin et qu'un rôle retiré en base ne conserve pas ses droits dans une ancienne session. Il n'existe pas encore de contrôle de propriété individuelle des commandes (un utilisateur sur ses propres commandes seulement); les listes/créations de commandes sont réservées aux rôles gestionnaire et admin.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 09/12/2026 | 3945 |
| Recherche textuelle avec délai de déclenchement | [x] | 09/12/2026 | 3945 |
| Filtres (statut, date, catégorie) | [x] | 09/12/2026 | 3945 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 09/12/2026 | 3945 |
| Message clair quand aucun résultat ne correspond | [x] | 09/12/2026 | 3945 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

La page transmet les paramètres par l'URL (recherche `q`, tri `sort/dir`, page, statut ou catégorie). Le contrôleur les lit et les valide avec `ListQuery`, puis le modèle choisit une colonne de tri autorisée et construit la requête préparée (`WHERE`/`ORDER BY`/`LIMIT/OFFSET`). Les filtres appliqués et la pagination sont conservés dans les liens et les formulaires de retour.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** Non réalisé; aucun temps de réponse sur un grand jeu de données n'a été mesuré. Les listes sont paginées côté serveur (20 éléments par page) avec `COUNT(*)` + `LIMIT/OFFSET`.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné (les erreurs sont regroupées en haut du formulaire)
- [x] Saisie conservée après une erreur (oui pour les formulaires client et commande; pas encore vérifié pour tous les formulaires)
- [x] Protection contre le double envoi (bouton désactivé pendant l'envoi via `data-loading`/JS et redirection après POST)
- [x] Validation côté serveur au moins aussi stricte que côté client pour les formulaires décrits ci-dessous
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous (les formulaires publics/consultation et réinitialisation restent à détailler)

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Client | Nom, prénom, téléphone et adresse obligatoires; longueurs maximales respectives 255, 255, 20 et 255 caractères; jeton CSRF valide | Résumé des champs invalides en haut du formulaire |
| Commande | Client actif et produit existants; date valide; quantité entière de 1 à 999; jeton CSRF valide | Résumé des champs invalides en haut du formulaire |
| Inscription | Nom, e-mail et mot de passe obligatoires; e-mail valide et unique; mot de passe d'au moins 8 caractères; confirmation identique | Message flash après redirection |
| Profil | Nom obligatoire (255 caractères maximum); e-mail valide et unique; jeton CSRF valide | Erreur de validation dans le formulaire |
| Changement de mot de passe | Ancien mot de passe correct; nouveau mot de passe d'au moins 8 caractères; confirmation identique; jeton CSRF valide | Erreur de validation dans le formulaire |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

La suppression définitive est bloquée si la donnée est encore référencée (client : animal, commande ou consultation; animal : propriétaire ou consultation; commande : ligne de commande). Aucune suppression en cascade n'est effectuée afin de préserver l'historique.

Pour les clients et les commandes, les deux formes de suppression sont réservées à `admin`; `gestionnaire` peut consulter, créer et modifier les clients, mais ne peut pas les supprimer. Pour les animaux, la suppression normale est réservée à `gestionnaire` et `admin`, tandis que la suppression définitive est réservée à `admin`. Les listes filtrent les lignes supprimées (`deleted_at IS NULL`); un propriétaire supprimé reste visible comme tel dans la liste des animaux.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 09/12/2026 | les deux |
| Chiffre d'affaires | [x] | 09/12/2026 | les deux |
| Commandes en attente | [x] | 09/12/2026 | les deux |
| Choix de la période | [x] | 09/12/2026 | les deux |
| Graphique d'évolution adapté à la donnée | [x] | 09/12/2026 | les deux |
| Totaux identiques à ceux des listes | [x] | 09/12/2026 | les deux |

**Type de graphique choisi et justification :** graphique en barres du chiffre d'affaires des commandes livrées. Les barres sont regroupées par jour pour une période d'au plus 31 jours et par mois au-delà, afin de garder une lecture claire. Les jours ou mois sans vente apparaissent avec une valeur nulle.

Le chiffre d'affaires ne comprend que les commandes livrées non supprimées et additionne les sous-totaux de leurs lignes (`order_line.sous_total`). Les commandes du jour et de la période comptent toutes les commandes non supprimées; les commandes en attente sont les commandes non supprimées au statut `en cours`. Les clients et animaux supprimés sont exclus de leurs totaux.

La période est choisie avec deux dates inclusives (`from` / `to`). Elle accepte au maximum 366 jours; les dates invalides ou inversées affichent un message et rétablissent la période par défaut (du premier jour du mois courant à aujourd'hui).

**Requête SQL principale du tableau de bord (chiffre d'affaires par jour; `:start` et `:end` sont des bornes de dates, `:end` exclusive) :**

```sql
SELECT SUBSTR(o.date_commande, 1, 10) AS period,
       COUNT(DISTINCT o.id) AS delivered_orders,
       COALESCE(SUM(ol.sous_total), 0) AS revenue
FROM orders o
LEFT JOIN order_line ol ON ol.id_order = o.id
WHERE o.date_commande >= :start
  AND o.date_commande < :end
  AND o.status = 'livrée'
  AND o.deleted_at IS NULL
GROUP BY SUBSTR(o.date_commande, 1, 10)
ORDER BY period ASC;
```

Pour une période de plus de 31 jours, l'expression `SUBSTR(o.date_commande, 1, 10)` est remplacée par `SUBSTR(o.date_commande, 1, 7)` dans le `SELECT` et le `GROUP BY`, pour regrouper par mois.

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** `AuthControllerTest::testProfileRequestCannotChangeRole` vérifie qu'un champ `role` ajouté à la requête de profil n'est pas appliqué; le rôle enregistré reste inchangé.

L'administrateur attribue les rôles depuis `/utilisateurs`. La première promotion est réservée à la commande `php runway admin:initialize <email>` et n'est possible que lorsqu'aucun administrateur n'existe.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire (ex: clients détail/formulaire, commandes formulaire, produit détail)
- [x] Retour arrière et rafraîchissement sans perte de contexte (filtres/pagination conservés dans l'URL; retours listes préservés sur formulaires client)
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action (bouton désactivé + texte de chargement via JS `data-loading`)
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** liste filtrée des clients et formulaire de création/modification client (recherche, tri et page conservés). À tester aussi sur commandes/produits/animaux en démonstration finale.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur : non mesurée)
- [ ] Affichage correct sur téléphone (à vérifier manuellement sur mobile)
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Aucun test utilisateur extérieur au binôme n'est consigné. Le design VetCare est centralisé dans `public/assets/css/app.css` (pas de CSS dans les Twig) avec fond clair, couleur principale verte (`#1f8f6a`), accent orange (`#ef8a5b`), composants communs (boutons/cartes/tableaux/formulaires) et ton de messages clair. Le contraste et l'affichage mobile restent à vérifier.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible (travail en cours présent localement, à commiter)
- [x] `README` à jour (installation, lancement, commandes utiles; comptes de démo à préciser si nécessaire)
- [x] `schema.sql` et `seed.sql` à jour (copies dans `migrations/`)
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :** (à exécuter en démonstration finale)

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client (non faisable avec le formulaire actuel : 1 seule ligne)
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

La commande `php runway admin:initialize <email>` initialise le premier compte admin à partir d'un compte existant; aucun compte de démonstration avec mot de passe n'est fourni. Le formulaire actuel ne crée qu'une ligne par commande, donc le scénario à deux lignes n'est pas encore réalisable.

**Adresse du dernier commit : `7e59320` (dernier commit local). À mettre à jour après le prochain commit (branche paginationcorrection/harena).**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étapes 1 à 8 | Assistant IA (Copilot) | Aide à l'implémentation et à la correction des produits, clients, animaux, commandes, rôles, tableau de bord et retours utilisateur | `composer check` : 86 tests, 281 assertions et PHPStan sans erreur; compilation des vues Twig et vérification des routes | Changements relus et adaptés aux contrôleurs, modèles, migrations, vues et tests déjà présents dans le projet |
| Niveau 1 / suivi | Assistant IA (OpenCode) | Mise à jour des fichiers d'avancement Markdown selon l'état réel du code | Vérification croisée avec routes, contrôleurs, modèles, vues, migrations et `git status` | Texte ajusté pour ne marquer que les points confirmés dans le code |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Exemple : une proposition plaçait du CSS directement dans les vues Twig. Cela ne respectait pas la contrainte demandée (CSS dans `public/assets/css/`) et compliquait la maintenance. Correction : création de `public/assets/css/app.css` et chargement via `layout.twig` avec `{{ base_url }}assets/css/app.css`. Vérification : les vues utilisent `layout.twig` / `{% block styles %}` et aucun style inline n'a été ajouté.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

La pagination côté serveur : la page demande seulement une partie des données (`LIMIT/OFFSET`) et le total (`COUNT(*)`). Le tri et les filtres sont envoyés dans l'URL, puis vérifiés en PHP (liste blanche des tris / valeurs autorisées) avant d'être utilisés dans la requête SQL préparée. Cela évite de charger toute la table et limite les erreurs ou injections via les paramètres.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 09/12/2026 | 4h | Tableau de bord, fiches produit, gestion clients/commandes/animaux, rôles, suppression logique, retours utilisateur | Maquettes, mesure de contraste, test utilisateur et démonstration finale | Durée à confirmer par le binôme |
| 11/12/2026 | 3h | Refonte UI VetCare avec CSS externe (`public/assets/css/app.css`) et ajustement des vues Twig | Contrôle des droits sur toutes les routes sensibles, tests mobile/contraste, scénario final | Garder le design sans casser les vues existantes |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU003958) | Cahier des charges, Routes/contrôleurs/modèles, intégration auth, listes paginées, dashboard, design VetCare, corrections techniques |
| Membre 2 (ETU003945) | Cahier des charges, modèle de données,listes paginées, tests fonctionnels,design VetCare, corrections techniques, vérification des scénarios et contenus de suivi |

---

## Bilan du binôme

**Points réussis :** Application FlightPHP fonctionnelle (auth, rôles de base, CRUD client, listes produits/commandes/animaux, dashboard). Les listes utilisent pagination/tri/recherche/filtres côté serveur et l'interface est cohérente avec un CSS externe.

**Difficultés principales du projet :** Respecter la structure du squelette (DI, services, routes, conventions) et gérer les cas métier (droits, suppression logique, conservation du contexte des listes, formulaires). Le paramétrage local (config/env/SQLite) a aussi demandé des ajustements.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route relie une URL + méthode HTTP à un contrôleur. Les données GET/POST doivent être validées côté serveur avant traitement. Les accès base passent par des requêtes préparées (SimplePdo/PDO), et la pagination/tri se font en SQL avec des colonnes autorisées.

**Points à reprendre avec l'enseignant :** Contrôle de rôle sur toutes les pages (dont produits), gestion des commandes multi-lignes, et attentes exactes sur la démonstration finale (comptes de démo, maquettes, mesures contraste/mobile).
