CREATE TABLE role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(255) NOT NULL
);

CREATE TABLE user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    role_id INTEGER NOT NULL,
    nom VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    FOREIGN KEY (role_id) REFERENCES role(id)
);

CREATE TABLE customer (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(255) NOT NULL,
    prenom VARCHAR(255) NOT NULL,
    num VARCHAR(20) NOT NULL,
    adresse VARCHAR(255) NOT NULL
);

CREATE TABLE race (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(255) NOT NULL
);

CREATE TABLE type_animal (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_race INTEGER NOT NULL,
    libelle VARCHAR(255) NOT NULL,
    FOREIGN KEY (id_race) REFERENCES race(id)
);

CREATE TABLE animal (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_type_animal INTEGER NOT NULL,
    nom VARCHAR(255) NOT NULL,
    date_naissance DATE NOT NULL,
    poids DECIMAL(10, 2) NOT NULL,
    sexe VARCHAR(10) CHECK (sexe IN ('M', 'F')),
    FOREIGN KEY (id_type_animal) REFERENCES type_animal(id)
);

CREATE TABLE animal_customer (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_animal INTEGER NOT NULL,
    id_customer INTEGER NOT NULL,
    FOREIGN KEY (id_animal) REFERENCES animal(id),
    FOREIGN KEY (id_customer) REFERENCES customer(id)
);

CREATE TABLE category (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(255) NOT NULL
);

CREATE TABLE product (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_category INTEGER NOT NULL,
    libelle VARCHAR(255) NOT NULL,
    description TEXT,
    prix_unitaire DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_category) REFERENCES category(id)
);

CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_customer INTEGER NOT NULL,
    date_commande DATE NOT NULL,
    status VARCHAR(20) CHECK (status IN ('en cours', 'expédiée', 'livrée', 'annulée')) NOT NULL,
    FOREIGN KEY (id_customer) REFERENCES customer(id)
);

CREATE TABLE order_line (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_order INTEGER NOT NULL,
    id_product INTEGER NOT NULL,
    quantite INTEGER NOT NULL,
    prix_unitaire DECIMAL(10, 2) NOT NULL,
    sous_total DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_order) REFERENCES orders(id),
    FOREIGN KEY (id_product) REFERENCES product(id)
);


