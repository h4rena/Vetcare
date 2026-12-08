# Guide SQLite

SQLite est une base de données relationnelle légère, sans serveur : la base est simplement un fichier (ex. `ma_base.db`).  
Le programme `sqlite3` permet de créer, consulter et modifier une base depuis le terminal. [3][5]

## 1. Installation

### Windows

1. Rendez-vous sur la page de téléchargement officielle de SQLite.
2. Téléchargez les *precompiled binaries* pour Windows.
3. Décompressez le fichier, par exemple dans `C:\sqlite`.
4. Ajoutez `C:\sqlite` à la variable d’environnement `PATH`, ou lancez directement :

```bat
C:\sqlite\sqlite3.exe
```

Vérifiez l’installation :

```bat
sqlite3 --version
```

### macOS

SQLite est généralement déjà installé. Vérifiez avec :

```bash
sqlite3 --version
```

Sinon, avec Homebrew :

```bash
brew install sqlite
```

### Linux

Sur Debian/Ubuntu :

```bash
sudo apt update
sudo apt install sqlite3
```

Sur Fedora :

```bash
sudo dnf install sqlite
```

Vérification :

```bash
sqlite3 --version
```

## 2. Créer et ouvrir une base

Pour créer ou ouvrir une base nommée `ecole.db` :

```bash
sqlite3 ecole.db
```

Si le fichier n’existe pas encore, SQLite le crée automatiquement. [3]

Vous entrez alors dans l’invite SQLite :

```text
sqlite>
```

Pour quitter :

```sql
.quit
```

ou :

```sql
.exit
```

## 3. Commandes utiles du shell

| Commande | Rôle |
|---|---|
| `.tables` | Lister les tables |
| `.schema nom_table` | Afficher la structure d’une table |
| `.headers on` | Afficher les noms de colonnes |
| `.mode column` | Afficher les résultats en colonnes |
| `.databases` | Afficher les bases ouvertes |
| `.quit` | Quitter SQLite |

Exemple :

```sql
.headers on
.mode column
.tables
```

## 4. Types de données

SQLite utilise un typage dynamique. Les valeurs sont stockées principalement comme `NULL`, `INTEGER`, `REAL`, `TEXT` ou `BLOB`. [4][7]

| Type conseillé | Usage |
|---|---|
| `INTEGER` | Entiers : âge, identifiant, quantité |
| `REAL` | Nombres décimaux : prix, moyenne |
| `TEXT` | Texte : nom, e-mail, description |
| `BLOB` | Données binaires : image, fichier |
| `NULL` | Valeur absente |

SQLite accepte aussi des noms de types SQL classiques comme `VARCHAR(100)`, `FLOAT`, `BOOLEAN` ou `DATE`, mais les convertit selon des règles de compatibilité de type. [4]

## 5. Créer une table

La commande `CREATE TABLE` définit une table, ses colonnes, leurs types et leurs contraintes. [2]

```sql
CREATE TABLE etudiants (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prenom TEXT NOT NULL,
    email TEXT UNIQUE,
    age INTEGER CHECK (age >= 0),
    date_inscription TEXT DEFAULT CURRENT_DATE
);
```

### Contraintes courantes

| Contrainte | Rôle |
|---|---|
| `PRIMARY KEY` | Identifiant unique de la ligne |
| `AUTOINCREMENT` | Incrémente automatiquement l’identifiant |
| `NOT NULL` | Interdit une valeur nulle |
| `UNIQUE` | Interdit les doublons |
| `DEFAULT` | Valeur par défaut |
| `CHECK` | Condition de validation |
| `FOREIGN KEY` | Lien vers une autre table |

## 6. Insérer des données

```sql
INSERT INTO etudiants (nom, prenom, email, age)
VALUES ('Dupont', 'Alice', 'alice@example.com', 20);
```

Insérer plusieurs lignes :

```sql
INSERT INTO etudiants (nom, prenom, email, age)
VALUES
    ('Martin', 'Paul', 'paul@example.com', 22),
    ('Bernard', 'Lina', 'lina@example.com', 19);
```

## 7. Lire des données

Sélectionner toutes les colonnes :

```sql
SELECT * FROM etudiants;
```

Sélectionner certaines colonnes :

```sql
SELECT nom, prenom, age
FROM etudiants;
```

Filtrer avec `WHERE` :

```sql
SELECT *
FROM etudiants
WHERE age >= 20;
```

Trier les résultats :

```sql
SELECT nom, prenom, age
FROM etudiants
ORDER BY age DESC;
```

Limiter le nombre de résultats :

```sql
SELECT *
FROM etudiants
LIMIT 5;
```

## 8. Modifier et supprimer

Mettre à jour une ligne :

```sql
UPDATE etudiants
SET age = 21
WHERE id = 1;
```

Supprimer une ligne :

```sql
DELETE FROM etudiants
WHERE id = 2;
```

Attention : sans `WHERE`, `UPDATE` ou `DELETE` affecte toutes les lignes de la table.

## 9. Relations entre tables

Créez une deuxième table liée à `etudiants` :

```sql
CREATE TABLE cours (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    titre TEXT NOT NULL
);

CREATE TABLE inscriptions (
    etudiant_id INTEGER,
    cours_id INTEGER,
    PRIMARY KEY (etudiant_id, cours_id),
    FOREIGN KEY (etudiant_id) REFERENCES etudiants(id),
    FOREIGN KEY (cours_id) REFERENCES cours(id)
);
```

Activez les clés étrangères :

```sql
PRAGMA foreign_keys = ON;
```

Joindre deux tables :

```sql
SELECT e.nom, e.prenom, c.titre
FROM etudiants e
JOIN inscriptions i ON e.id = i.etudiant_id
JOIN cours c ON c.id = i.cours_id;
```

## 10. Modifier une table

Ajouter une colonne :

```sql
ALTER TABLE etudiants
ADD COLUMN telephone TEXT;
```

Renommer une table :

```sql
ALTER TABLE etudiants
RENAME TO eleves;
```

Supprimer une table :

```sql
DROP TABLE etudiants;
```

## 11. Exemple complet

```sql
-- Créer la base et les tables
CREATE TABLE produits (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL,
    prix REAL NOT NULL CHECK (prix >= 0),
    stock INTEGER NOT NULL DEFAULT 0
);

-- Insérer des produits
INSERT INTO produits (nom, prix, stock)
VALUES
    ('Clavier', 29.99, 15),
    ('Souris', 19.50, 30),
    ('Écran', 149.00, 5);

-- Afficher les produits chers
SELECT nom, prix
FROM produits
WHERE prix > 20
ORDER BY prix DESC;

-- Mettre à jour le stock
UPDATE produits
SET stock = stock - 1
WHERE nom = 'Clavier';

-- Supprimer un produit
DELETE FROM produits
WHERE nom = 'Souris';
```

## 12. Utiliser SQLite avec Python

Python inclut le module `sqlite3`, qui permet de se connecter à une base SQLite. [1]

```python
import sqlite3

# Connexion : crée le fichier s'il n'existe pas
connexion = sqlite3.connect("ecole.db")
curseur = connexion.cursor()

# Créer une table
curseur.execute("""
    CREATE TABLE IF NOT EXISTS etudiants (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL,
        prenom TEXT NOT NULL,
        age INTEGER
    )
""")

# Insérer une donnée
curseur.execute(
    "INSERT INTO etudiants (nom, prenom, age) VALUES (?, ?, ?)",
    ("Dupont", "Alice", 20)
)

# Sauvegarder les modifications
connexion.commit()

# Lire les données
curseur.execute("SELECT id, nom, prenom, age FROM etudiants")
for ligne in curseur.fetchall():
    print(ligne)

# Fermer la connexion
connexion.close()
```

Utilisez toujours les paramètres `?` plutôt que de concaténer des valeurs dans la requête : cela évite les injections SQL.

## 13. Sauvegarde et export

Exporter une base vers un fichier SQL :

```bash
sqlite3 ecole.db .dump > sauvegarde.sql
```

Restaurer une sauvegarde :

```bash
sqlite3 nouvelle_base.db < sauvegarde.sql
```

## 14. Bonnes pratiques

- Utilisez `INTEGER PRIMARY KEY AUTOINCREMENT` pour les identifiants.
- Ajoutez `NOT NULL` aux champs obligatoires.
- Utilisez `UNIQUE` pour les e-mails, noms d’utilisateur ou codes.
- Activez `PRAGMA foreign_keys = ON;` pour respecter les relations.
- Faites des sauvegardes régulières du fichier `.db`.
- Utilisez des requêtes paramétrées dans vos programmes.