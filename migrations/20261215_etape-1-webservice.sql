CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_customer INTEGER NOT NULL,
    montant DECIMAL(10, 2) NOT NULL,
    date_commande TEXT NOT NULL,
    status VARCHAR(20) CHECK (status IN ('en cours', 'expédiée', 'livrée', 'annulée')) NOT NULL,
    deleted_at TEXT NULL,
    FOREIGN KEY (id_customer) REFERENCES customer(id)
);
