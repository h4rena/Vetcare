# PROJET CLINIQUE VETO (FLIGHT PHP)
## 1.base de donnees & tables (en sqlite3)
_table obligatoire: User, Customer, Category, Product, Order, OrderLine
role:id,libelle
user:id,nom,email,mdp,id_role(fk)
customer:id,nom,num,addresse
race:id,libelle
type_animal:id,libelle,id_race(fk)
animal:id,nom,date_de_naissance,poids,id_typeanimal(fk)
animal_customer:id,id_animal(fk),id_customer(fk)
category:id,libelle
product:id,libelle,id_category(fk),prix_unit,description
order(panier):id,date_commande,status (en attente),id_customer(fk)
orderline(panier_achat):id,id_order(fk),id_produit,quantite,prix_unit,sous_total

## 2.fonctionnalites attendues & pistes de recherche

### Authentification (3958)
- [ ] Inscription
- [ ] Connexion
- [x] Déconnexion
- [x] Réinitialisation du mot de passe
- [ ] Recherche — Comment stocker un mot de passe en sécurité ?
- [ ] Recherche — Session ou jeton : quelle différence ?

### Autorisation (qui?)
- [ ] Quatre rôles définis (visiteur, utilisateur, gestionnaire, administrateur)
- [ ] Pages et actions réservées selon le rôle
- [ ] Recherche — Authentification et autorisation : quelle différence ?
- [ ] Recherche — Où vérifier les droits ?

### Navigation (qui?)
- [ ] Menu de navigation
- [ ] Une adresse par écran
- [ ] Page introuvable (404)
- [ ] Recherche — Que désigne une route ?
- [ ] Recherche — Comment traiter une adresse inexistante ?

### Listes (qui?)
- [ ] Liste des clients (pagination, tri, recherche, filtres)
- [ ] Liste des produits (pagination, tri, recherche, filtres)
- [ ] Liste des commandes (pagination, tri, recherche, filtres)
- [ ] Recherche — Pagination côté client ou côté serveur ?
- [ ] Recherche — Comment trier et filtrer sans tout charger ?

### Détail (qui?)
- [ ] Fiche détaillée d'un élément avec ses données liées
- [ ] Recherche — En quoi consiste le problème N+1 ?
- [ ] Recherche — Comment réagir à un identifiant inexistant ?

### Formulaire (qui?)
- [ ] Création avec validation
- [ ] Modification avec validation
- [ ] Recherche — Où valider les données ?
- [ ] Recherche — Comment éviter le double envoi ?

### Suppression (qui?)
- [ ] Suppression avec confirmation
- [ ] Recherche — Suppression logique ou définitive ?
- [ ] Recherche — Que devient une donnée liée ?

### Tableau de bord (qui?)
- [ ] Quelques indicateurs clés
- [ ] Un graphique
- [ ] Recherche — Quels indicateurs pour ce métier ?
- [ ] Recherche — Quel graphique pour quelle donnée ?

### Profil et paramètres (qui?)
- [ ] Modification du profil
- [ ] Modification du mot de passe
- [ ] Recherche — Quelles modifications demandent une vérification supplémentaire ?

### Retour utilisateur (qui?)
- [ ] Messages de succès et d'erreur
- [ ] Indicateur de chargement
- [ ] État vide
- [ ] Recherche — Quels états prévoir pour chaque écran ?
- [ ] Recherche — Comment présenter une erreur sans détail technique ?