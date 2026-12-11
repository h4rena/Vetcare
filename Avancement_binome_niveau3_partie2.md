# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | … |
| ETU 1 (numéro étudiant du membre 1) | … |
| Membre 2 (nom, prénom) | … |
| ETU 2 (numéro étudiant du membre 2) | … |
| Contexte choisi (gargote, papeterie, autre) | Clinique vétérinaire |
| Nom du projet | VetCare |
| Adresse du dépôt Git | https://github.com/h4rena/clinique-veterinaire |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [ ] Vérification de l'adresse e-mail fonctionnelle
- [ ] Journal des actions sensibles consultable par l'administrateur
- [ ] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** La vérification d'adresse e-mail, le journal des actions sensibles et l'historique des changements de statut de commande ne sont pas implémentés. La réinitialisation de mot de passe utilise un jeton expirant et à usage unique, mais le lien est affiché dans l'interface de développement : aucun envoi d'e-mail n'est configuré. Les tests de sécurité spécifiques de la partie 1 restent à identifier et à valider.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | À faire | — |
| 2 | Alertes du tableau de bord | À faire | — |
| 3 | Préférences de l'utilisateur | À faire | — |
| 4 | Gestion de la perte de connexion | À faire | — |
| 5 | Contrôle qualité final | En cours | — |
| 6 | Jalon final du niveau 3 et démonstration | À faire | — |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [ ] | — | — |
| Restauration d'un élément | [ ] | — | — |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [ ] | — | — |
| Restauration et suppression définitive écrites dans le journal | [ ] | — | — |
| Règle appliquée aux données liées lors d'une restauration | [ ] | — | — |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Non définie : la suppression logique (`deleted_at`) et la suppression définitive existent pour certaines entités, mais il n'y a pas d'écran de corbeille ni de restauration.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

À trancher par le binôme. Aucune suppression automatique après délai n'est actuellement implémentée.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [ ] | — | — |
| Alerte de commandes en retard | [ ] | — | — |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [ ] | — | — |
| Lien de chaque alerte vers la liste filtrée correspondante | [ ] | — | — |
| Calcul des alertes réalisé côté base de données | [ ] | — | — |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : Non défini; le schéma `product` ne contient ni quantité en stock ni seuil.
- Critère d'une commande en retard : Non défini; aucune règle de retard n'est implémentée.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Non applicable pour le moment : product ne contient aucune colonne de stock ou de seuil.
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | — | — |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | — | — |
| Activation et désactivation des notifications | [ ] | — | — |
| Préférences enregistrées côté serveur | [ ] | — | — |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | — | — |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Non définie; les vues actuelles sont en français et aucun système de fichiers de langue ou de préférences utilisateur n'est présent.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | — | — |
| Saisie du formulaire conservée après l'échec | [ ] | — | — |
| Bouton pour réessayer | [ ] | — | — |
| Détection de l'état en ligne ou hors ligne | [ ] | — | — |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | — | — |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Non testé. Le JavaScript actuel gère l'état de chargement des formulaires, mais ne détecte pas la perte de réseau et ne propose pas de mécanisme de nouvel essai.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Le serveur peut enregistrer la requête même si la réponse n'arrive pas au navigateur. L'utilisateur qui réessaie peut alors créer une seconde commande. Il faut une clé d'idempotence unique, enregistrée et vérifiée côté serveur avant de créer la commande.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** Les étapes corbeille/restauration, alertes de stock et de retard, préférences et résilience hors ligne ne sont pas réalisées. La vérification d'e-mail, le journal d'audit et l'historique des statuts de commande manquent aussi. Les paiements en ligne et l'envoi d'e-mails ne sont pas configurés. Le README référence `migrations/schema.sql` et `migrations/seed.sql`, mais ces deux fichiers n'existent pas; les migrations versionnées et `seed-11-12-26.sql` sont présents.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : https://github.com/h4rena/clinique-veterinaire/commit/943275a929fc6d0407e0e4bd30df8bb841b3263c**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Fonctionnalité boutique | Copilot (VS Code) | Ajout d'un panier, validation de commande pour visiteurs et utilisateurs connectés, et correction de l'accès refusé | `composer check` : 112 tests réussis et PHPStan sans erreur; compilation des vues Twig et application de la migration SQLite | Après le signalement du 403, déplacement des routes panier hors du groupe réservé aux gestionnaires; ajout de tests dédiés et documentation du paiement non configuré |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première version avait placé les routes du panier dans le groupe réservé aux gestionnaires. Le 403 signalé en test a permis de retrouver le mauvais groupe de routes; les routes d'achat ont été déplacées dans le groupe public, puis `composer check` a été relancé avec succès.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Une migration SQL versionnée fait évoluer le schéma sans modifier l'historique des anciennes migrations. Elle doit être appliquée à la base utilisée par l'application; sinon, le code qui lit une nouvelle colonne, comme `customer.user_id`, échoue avec « no such column ».

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Non mesurée | Panier et finalisation de commande; correction des routes publiques; application de la migration; tests et analyse statique | Étapes 1 à 4, contrôle qualité sur appareils, scripts de schéma/seed et démonstration | Décisions de conception et informations du binôme à confirmer |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | À renseigner par le binôme |
| Membre 2 (ETU 2) | À renseigner par le binôme |

---

## Bilan final du projet

**Points réussis :** Le projet comprend une authentification avec réinitialisation de mot de passe par jeton expirant, un catalogue, un panier et une création de commande transactionnelle. Les tests PHPUnit et PHPStan passent; les routes d'achat sont accessibles sans compte.

**Difficultés principales du projet :** Plusieurs exigences de la partie 2 et certains prérequis de la partie 1 ne sont pas encore implémentés. La réinitialisation de mot de passe n'envoie pas de courriel en l'absence de service mail; la base doit aussi être à jour avec les migrations pour correspondre au code.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route associe une URL et une méthode HTTP à une action, et les middlewares peuvent restreindre cette action selon le rôle. Un formulaire POST envoie les données au serveur, où elles doivent être validées avant l'écriture en base. Les migrations versionnées maintiennent le schéma de base en accord avec le code.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** À compléter par le binôme; les éléments du niveau 1 ne sont pas consignés dans ce dépôt.

**Points à reprendre avec l'enseignant :** Confirmer les critères de validation des étapes non terminées, les règles de corbeille et d'alerte attendues, ainsi que les tests de sécurité à fournir pour la partie 1.
