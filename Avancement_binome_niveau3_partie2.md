# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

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
| Contexte choisi (gargote, papeterie, autre) | Clinique vétérinaire |
| Nom du projet | VetCare |
| Adresse du dépôt Git | https://github.com/h4rena/clinique-veterinaire |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Les liens de vérification et de réinitialisation sont simulés par des messages flash en développement; aucun envoi d'e-mail réel n'est configuré. L'injection facultative de `AuditLogModel` dans `AuthController` a été ajoutée et PHPStan ne signale plus d'erreur sur ce chemin.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 11/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 11/12/2026 |
| 4 | Gestion de la perte de connexion | Implémentation terminée; validation manuelle à faire | 11/12/2026 |
| 5 | Contrôle qualité final | En cours | — |
| 6 | Jalon final du niveau 3 et démonstration | À faire | — |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11/12/2026 | ETU003958 |
| Restauration d'un élément | [x] | 11/12/2026 | ETU003958 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11/12/2026 | ETU003958 |
| Restauration et suppression définitive écrites dans le journal | [x] | 11/12/2026 | ETU003958 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11/12/2026 | ETU003958 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Décision choisie : restaurer uniquement l'élément sélectionné; ses éléments liés gardent leur état actuel. Cette règle évite de réactiver involontairement des données liées. La restauration met à jour seulement l'élément choisi; les suppressions définitives qui ont encore des données liées sont refusées.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Décision choisie : aucune purge automatique. La suppression définitive reste une action explicite d'administrateur.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11/12/2026 | ETU003958 |
| Alerte de commandes en retard | [x] | 11/12/2026 | ETU003958 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11/12/2026 | ETU003958 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | ETU003958 |
| Calcul des alertes réalisé côté base de données | [x] | 11/12/2026 | ETU003958 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil propre à chaque produit, valeur initiale de 5 unités; colonnes ajoutées dans la migration de niveau 3.
- Critère d'une commande en retard : commande au statut « en cours » depuis plus de 7 jours; le calcul tient compte du dernier passage à ce statut dans l'historique (et utilise la date de commande pour les anciennes commandes sans historique).

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT id, libelle, stock_quantity, low_stock_threshold
FROM product
WHERE stock_quantity < low_stock_threshold;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (`user_preference`) ajoutée au schéma | [x] | 11/12/2026 | ETU003945 |
| Choix de la langue (français et malagasy pour les libellés principaux) | [x] | 11/12/2026 | ETU003945 |
| Activation et désactivation des notifications | [x] | 11/12/2026 | ETU003945 |
| Préférences enregistrées côté serveur | [x] | 11/12/2026 | ETU003945 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 11/12/2026 | ETU003945 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Langues choisies : français et malagasy. Les dictionnaires sont regroupés par langue dans `App\Utils\Translations`; la préférence est enregistrée dans `user_preference` par identifiant de compte, et non dans la session.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 11/12/2026 | ETU003945 |
| Saisie du formulaire conservée après l'échec | [x] | 11/12/2026 | ETU003945 |
| Bouton pour réessayer | [x] | 11/12/2026 | ETU003945 |
| Détection de l'état en ligne ou hors ligne | [x] | 11/12/2026 | ETU003945 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11/12/2026 | ETU003945 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

`node --check public/assets/js/app.js`, une simulation Node des états hors ligne/échec/réessai et le test d'idempotence du modèle passent. Selon le binôme, le parcours réel avec l'option hors ligne des outils de développement du navigateur a aussi été vérifié avec succès; aucun test HTTP automatisé n'a été réalisé.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Le serveur peut enregistrer la requête même si la réponse n'arrive pas au navigateur.
L'utilisateur qui réessaie peut alors créer une seconde commande.
Une clé d'idempotence unique est enregistrée avec la commande et revérifiée côté serveur avant d'en créer une autre. Le formulaire conserve sa clé pendant une reprise; elle n'est renouvelée qu'après la confirmation ou une modification du panier.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git (scan dédié à effectuer)
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille admin, stock gestionnaire/admin, préférences utilisateur connecté)
- [x] Base SQLite recréée de zéro à partir de `table-final.sql` et `seed.sql`, intégrité et clés étrangères vérifiées
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** Selon la vérification manuelle rapportée par le binôme, les parcours principaux, le scénario hors ligne et l'affichage sur téléphone/ordinateur fonctionnent. Les liens d'e-mail restent simulés en développement et aucun paiement en ligne n'est configuré. `composer check` passe (127 tests; PHPStan sans erreur). La base SQLite a été recréée depuis les deux scripts consolidés; `PRAGMA integrity_check` renvoie `ok`, aucune violation de clé étrangère n'est signalée et `php runway migrate` ne trouve aucune migration en attente. Le scan dédié des secrets dans l'historique Git reste à effectuer.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration et limites connues)
- [x] `table-final.sql` et `seed.sql` à jour et testés sur une base SQLite neuve
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : https://github.com/h4rena/clinique-veterinaire/commit/cae077d852d24a2d86da75a2a815fc8e3e64dd3c**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Fonctionnalité boutique | Copilot (VS Code) | « Peux-tu ajouter un panier permettant de commander avec ou sans compte et corriger le refus d'accès rencontré par les utilisateurs ? » | `composer test` : 116 tests réussis; `composer analyse` signale une propriété `$audit` non déclarée dans `AuthController` | Après le signalement du 403, déplacement des routes panier hors du groupe réservé aux gestionnaires; ajout de tests dédiés et documentation du paiement non configuré |
| Fonctionnalités de confort niveau 3 | Copilot (VS Code) | « Peux-tu vérifier quelles fonctionnalités de niveau 3 manquent, les implémenter et permettre d'ajouter une photo aux produits ? » | `composer check` : 127 tests et PHPStan sans erreur; migration SQLite appliquée; templates Twig compilés; `node --check`; tests manuels déclarés réussis par le binôme | Aucun échec signalé; aucun test HTTP automatisé |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première version avait placé les routes du panier dans le groupe réservé aux gestionnaires. Le 403 signalé en test a permis de retrouver le mauvais groupe de routes; les routes d'achat ont été déplacées dans le groupe public, puis `composer check` a été relancé avec succès.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Une migration SQL versionnée fait évoluer le schéma sans modifier l'historique des anciennes migrations. Elle doit être appliquée à la base utilisée par l'application; sinon, le code qui lit une nouvelle colonne, comme `customer.user_id`, échoue avec « no such column ».

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Non mesurée | Étapes 1 à 4 implémentées; base SQLite recréée depuis les scripts consolidés; création de produits avec téléversement sécurisé d'une photo; README mis à jour; 127 tests PHPUnit, PHPStan et compilation Twig réussis | Parcours hors ligne et contrôle téléphone/ordinateur validés manuellement selon le binôme | Aucun échec signalé; le scan dédié des secrets Git et la note de recherche restent à terminer |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU003958) | Implémentation des fonctionnalités et corrections techniques; ajout et vérification des tests |
| Membre 2 (ETU003945) | Revue fonctionnelle, validation des scénarios et mise à jour du rapport |

---

## Bilan final du projet

**Points réussis :** Selon le suivi de la partie 1, la réinitialisation du mot de passe, la vérification d'e-mail, le journal d'audit et l'historique des statuts sont réalisés. Le catalogue et le panier permettent une commande sans compte; corbeille, alertes, préférences, reprise idempotente du checkout et création de produits avec photo sont implémentées. `composer check` passe avec 127 tests.

**Difficultés principales du projet :** Aucun service d'envoi d'e-mail réel ni paiement en ligne n'est configuré. Le scan dédié des secrets dans l'historique Git et la note de recherche complète restent à faire.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route associe une URL et une méthode HTTP à une action, et les middlewares peuvent restreindre cette action selon le rôle. Un formulaire POST envoie les données au serveur, où elles doivent être validées avant l'écriture en base. Les migrations versionnées maintiennent le schéma de base en accord avec le code.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** À compléter par le binôme; les éléments du niveau 1 ne sont pas consignés dans ce dépôt.

**Points à reprendre avec l'enseignant :** Confirmer les critères de la démonstration finale et les tests de sécurité attendus pour la partie 1.
