# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | h4rena |
| ETU 1 (numéro étudiant du membre 1) | ETU003958 |
| Membre 2 (nom, prénom) | Panini-Tacos |
| ETU 2 (numéro étudiant du membre 2) | ETU003945 |
| Contexte choisi (gargote, papeterie, autre) | veterinaire |
| Nom du projet | Vetcare |
| Adresse du dépôt Git | https://github.com/h4rena/Vetcare |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12 |
| 2 | Environnement installé | Terminé | 07/12 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12 |
| 5 | Modèle de données et base SQLite | En cours | — |
| 6 | Première entité de bout en bout (clients) | Terminé | 09/12/2026 |
| 7 | Authentification et rôles | Terminé | 09/12/2026 |
| 8 | Maquettes et retours visuels | En cours | — |
| 9 | Jalon de fin de séance | En cours | — |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Nous avons choisi le contexte (clinique veterinaire) et le nom du projet ensemble. h4rena (ETU003958) a cree le depot GitHub et le .gitignore, Panini-Tacos (ETU003945) a rejoint le depot. 
Nous avons fixe des regles simples: une branche par tache, des commits clairs, puis fusion

**Difficultés rencontrées :** Il fallait se mettre d accord sur l usage de Git
---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.5.13)
- [x] Composer installé (version : 2.11.3)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Verifier que les outils PHP sont bien installes, surtout pdo_sqlite

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**
Le navigateur envoie une requete a public/index.php qui demarre l application. Flight lit la route dans app/config/routes.php et appelle le controleur. Le controleur renvoie une page Twig au navigateur

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter la page d’accueil | x | x | x | x |
| Créer un compte | x | . | . | . |
| Se connecter / se déconnecter | x | x | x | x |
| Modifier son mot de passe| . | x | x | x |
| Demander une réinitialisation de mot de passe | x | x | x | x |
| Créer ou modifier un compte utilisateur| . | . | . | x |
| Attribuer ou modifier un rôle | . | . | . | x |
| Consulter les clients et les commandes | . | . | x | x |
| Créer ou modifier un client et créer une commande | . | . | x | x |
| Supprimer logiquement un client ou une commande | . | . | . | x |
| Supprimer logiquement un animal | . | . | x | x |
| Supprimer définitivement clients, animaux ou commandes | . | . | . | x |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Probleme N+1 | Une requete charge la liste, puis une requete par element charge ses relations (1 + N). Une jointure ou un chargement groupe evite cela; la fiche client utilise un nombre fixe de requetes. | [N+1](https://planetscale.com/blog/what-is-n-1-query-problem-and-how-to-solve-it) |
| Identifiant inexistant | L'identifiant est recherche avec une requete preparee. S'il n'existe pas, la page renvoie une erreur 404. | [HTTP 404](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/404), [PDO](https://www.php.net/manual/fr/pdo.prepare.php) |
| Validation des donnees | Les contrôles HTML sont contournables : le serveur doit valider les champs avant l'ecriture. Le modèle utilise ensuite une requête SQL preparee. | [Validation](https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html), [Formulaires](https://developer.mozilla.org/en-US/docs/Learn_web_development/Extensions/Forms/Form_validation) |
| Double envoi d'un formulaire | Apres un POST, une redirection 303 evite de renvoyer le formulaire au rafraichissement. Les envois simultanes demandent une protection supplementaire, comme une cle de deduplication. | [HTTP 303](https://developer.mozilla.org/en-US/docs/Web/HTTP/Reference/Status/303) |
| Indicateurs pour une clinique veterinaire | Le suivi peut inclure les clients, les animaux, les rendez-vous et les consultations. Le projet gère les clients, animaux, commandes et consultations; la prise de rendez-vous complète reste à développer. | [AVMA](https://www.avma.org/resources-tools/practice-management) |
| Graphique selon les donnees | Un histogramme compare des valeurs par période. Le tableau de bord regroupe le chiffre d'affaires livré par jour pour les périodes courtes et par mois pour les périodes longues; le choix de dates permet d'adapter la lecture. | [Data-to-Viz](https://www.data-to-viz.com/graph/barplot.html) |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ ] Fichier `schema.sql` écrit (le projet utilise des migrations SQL)
- [ ] Fichier `seed.sql` avec des données de démonstration (les exemples sont fournis par des migrations)
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Le schéma SQL définit les rôles et utilisateurs, les clients, les animaux et leurs propriétaires, les catégories et produits, les commandes et leurs lignes, ainsi que les consultations. Les relations sont établies par des clés étrangères. Les suppressions logiques utilisent `deleted_at` sur les clients, animaux et commandes; la suppression définitive est bloquée quand des relations doivent être préservées.

**Difficultés rencontrées :** La base locale ne possédait pas les colonnes `deleted_at` attendues par les listes. Une migration dédiée a corrigé le schéma; les migrations ont été suivies dans `_migrations`. Le projet s'appuie sur ces migrations plutôt que sur des fichiers `schema.sql` et `seed.sql`.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 09/12/2026 | … |
| Pagination | [x] | 09/12/2026 | … |
| Détail | [x] | 09/12/2026 | … |
| Page 404 pour un identifiant inexistant | [x] | 09/12/2026 | … |
| Formulaire de création avec validation côté serveur | [x] | 09/12/2026 | … |
| Modification | [x] | 09/12/2026 | … |
| Suppression avec confirmation | [x] | 09/12/2026 | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Le contrôleur reçoit les paramètres, valide les champs et le jeton CSRF, puis appelle le modèle avec des valeurs autorisées. Le modèle utilise des requêtes préparées; les erreurs sont affichées sans divulguer de détails SQL. Les vues Twig échappent les valeurs affichées et conservent le contexte de liste pendant le retour.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 09/12/2026 | … |
| Connexion avec mot de passe haché | [x] | 09/12/2026 | … |
| Déconnexion | [x] | 09/12/2026 | … |
| Protection des pages selon le rôle | [x] | 09/12/2026 | … |
| Contrôle des droits sur chaque route | [x] | 09/12/2026 | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Les tests vérifient que les rôles non autorisés sont refusés avec une réponse 403 et que les rôles `gestionnaire` et `admin` disposent uniquement des accès prévus. Les permissions relisent le rôle en base; une ancienne session ne conserve pas un privilège retiré.

---

## Étape 8 : Maquettes et retours visuels

- [x] Quelques indicateurs clés du tableau de bord
- [x] Graphique du chiffre d'affaires livré, par jour ou par mois selon la période
- [x] Recherche sur les indicateurs métier et le choix du graphique
- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Les styles centralisés utilisent un fond vert clair, une couleur principale verte (`#1f8f6a`), un accent orangé (`#ef8a5b`) et une police système. Les boutons, cartes, formulaires et tableaux partagent les mêmes composants; le contraste reste à mesurer.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée et alimentée par les migrations SQL
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : À renseigner après validation et commit des changements.**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 09/12/2026 | À renseigner | Listes et fiches clients/animaux, rôles, commandes, produits et tableau de bord; tests automatisés exécutés | Maquettes, test utilisateur, mesure du contraste et démonstration finale | Durée et répartition à confirmer par le binôme |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** À décrire par le binôme après sa démonstration.

**Difficultés principales du projet :** À compléter par le binôme.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** À expliquer avec les mots du binôme.

**Points à reprendre avec l'enseignant :** À préciser par le binôme.
