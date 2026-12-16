PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

CREATE TABLE orders_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_customer INTEGER NOT NULL,
    date_commande TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'en attente',
    FOREIGN KEY (id_customer) REFERENCES customer(id)
);

INSERT INTO orders_new (id, id_customer, date_commande, status)
SELECT id, id_customer, date_commande, status
FROM orders;

DROP TABLE orders;

ALTER TABLE orders_new RENAME TO orders;

COMMIT;

PRAGMA foreign_keys = ON;