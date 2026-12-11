# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11/12/2026 |
| 3 | Journal des actions sensibles | Terminé | 11/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 11/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 11/12/2026 |
| 6 | Jalon de la partie 1 | Terminé | 11/12/2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 08/12/2026 | les deux |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 08/12/2026 | les deux |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 08/12/2026 | les deux (simulé via lien flash en dev) |
| Page de saisie du nouveau mot de passe | [x] | 08/12/2026 | les deux |
| Jeton à usage unique, invalidé après emploi | [x] | 08/12/2026 | les deux |
| Message identique que le compte existe ou non | [x] | 08/12/2026 | les deux |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | les deux |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure (`+3600s`) pour laisser le temps a l'utilisateur tout en limitant la fenetre d'attaque.
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256 en base (`token_hash`), le token en clair circule seulement dans le lien; cela limite l'impact en cas de fuite de la base.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : simule en developpement (lien affiche en message flash). Aucun envoi e-mail reel configure.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton donne un acces sensible (changer le mot de passe). S'il expirait tard ou restait reutilisable, un lien intercepte ou fuite pourrait etre rejoue. L'expiration + usage unique reduit la fenetre d'attaque et bloque la reutilisation.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/2026 | les deux |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/2026 | les deux (simulé via lien flash en dev) |
| Renvoi possible du lien | [x] | 11/12/2026 | les deux |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | les deux |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026 | les deux |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | les deux |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte non vérifié peut se connecter et accéder à son profil pour renvoyer le lien, mais les routes protégées par rôles (clients, commandes, animaux, dashboard, gestion consultations, utilisateurs, etc.) sont bloquées et redirigent vers le profil avec un message. Cela évite de bloquer complètement l'utilisateur tout en empêchant l'usage des fonctionnalités sensibles avant confirmation de l'e-mail.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11/12/2026 | les deux |
| Connexions échouées enregistrées | [x] | 11/12/2026 | les deux |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/2026 | les deux |
| Changements de rôle enregistrés | [x] | 11/12/2026 | les deux |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/2026 | les deux |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/2026 | les deux |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/2026 | les deux |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `login_failed` | Détecter les tentatives d'accès suspectes (bruteforce / erreur répétée) sans stocker le mot de passe. |
| `user_role_changed` | Tracer les changements de privilèges (action sensible d'administration). |
| `customer_soft_deleted` / `customer_hard_deleted` | Tracer les suppressions de données clients (réversibles ou définitives). |
| `animal_soft_deleted` / `animal_hard_deleted` | Tracer les suppressions d'animaux (impact métier et données liées). |
| `order_soft_deleted` / `order_hard_deleted` | Tracer les suppressions de commandes. |
| `order_created` / `order_status_changed` | Tracer la création et les changements de statut des commandes (suivi opérationnel). |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11/12/2026 | les deux |
| Enregistrement automatique à chaque changement de statut | [x] | 11/12/2026 | les deux |
| Affichage chronologique dans le détail d'une commande | [x] | 11/12/2026 | les deux |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11/12/2026 | les deux |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| (création) | en cours | gestionnaire, admin |
| en cours | expédiée, annulée | gestionnaire, admin |
| expédiée | livrée, annulée | gestionnaire, admin |
| livrée | (aucun) | — |
| annulée | (aucun) | — |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | OK (validation modèle/contrôleur : jeton invalide/expiré refusé, message d'erreur) |
| Jeton de réinitialisation déjà utilisé | Refusé | OK (jeton marqué `used_at`, non réutilisable) |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | OK (même message flash, anti-énumération) |
| Plusieurs demandes rapprochées | Limite appliquée | OK (limite session : 3 demandes / 15 min par e-mail, test `AuthControllerTest`) |
| Accès au journal avec un compte non administrateur | Refus (403) | OK (route `/admin/journal` protégée par `AdminAccessMiddleware`, test middleware) |
| Changement de statut non autorisé par un utilisateur | Refus | OK (transition contrôlée côté serveur dans `OrderModel::changeStatus()` ; route réservée gestionnaire/admin) |

**Autres tests réalisés :** `vendor/bin/phpunit --filter AuthModelTest` (OK), `AuthControllerTest` (OK), `RoleAccessMiddlewareTest` (OK), `OrderModelTest` (OK), `OrderControllerTest` (OK), `vendor/bin/phpstan analyse --memory-limit=512M` (OK).

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : `405dec0` (merge `origin/dev` dans `niveau3p1/harena`, résolution conflit `database/veto.db`)**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étapes 1-4 | Assistant IA (OpenCode) | Compléter mot de passe oublié, vérification e-mail, journal d'audit, historique de statuts | PHPUnit ciblé + PHPStan ; inspection routes/contrôleurs/modèles | Ajout limite reset, ajout vérification e-mail (jeton hashé/expirant), journal d'audit, transitions de statut serveur, vues/routes/migrations |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Un test généré/modifié supposait encore que le changement d'e-mail de profil s'appliquait immédiatement. Le comportement voulu impose de conserver l'ancienne adresse jusqu'à confirmation. Repéré via l'échec PHPUnit puis correction du test et du contrôleur/modèle.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 4h | Étapes 1-4 (reset MDP, vérification e-mail, journal d'audit, historique statuts commandes), tests ciblés, README/rapport | Commit/push PR, test manuel complet en local | Conflit `database/veto.db` lors du merge avec `dev` (résolu) |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU003958) | Implémentation et vérification des fonctionnalités de sécurité (étapes 1-4), corrections tests |
| Membre 2 (ETU003945) | Revue fonctionnelle, validation des scénarios et mise à jour du rapport |

---

## Bilan de la partie 1

**Points réussis :** Mot de passe oublié sécurisé (jeton hashé/expirant/usage unique), vérification e-mail avec confirmation de changement d'adresse, journal d'audit admin, historique des statuts de commande.

**Difficultés principales :** Gestion des conflits de merge sur un fichier SQLite binaire (`database/veto.db`) et adaptation des tests existants au nouveau flux de vérification e-mail.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Une action sensible doit être prouvée (token), limitée dans le temps, à usage unique, et tracée (journal) sans exposer de secrets.

**Points à reprendre avec l'enseignant :** Faut-il tracer aussi les connexions réussies dans l'audit log ? Faut-il stocker le journal en base uniquement ou aussi en fichiers logs ?
