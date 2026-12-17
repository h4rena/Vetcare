PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

CREATE TABLE orders_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_customer INTEGER NOT NULL,
    date_commande TEXT NOT NULL,
    montant INTEGER NOT NULL,
    status TEXT NOT NULL DEFAULT 'en attente',
    FOREIGN KEY (id_customer) REFERENCES customer(id)
);

INSERT INTO orders_new (id, id_customer, date_commande, montant, status)
SELECT
    o.id,
    o.id_customer,
    o.date_commande,
    CAST(COALESCE((
        SELECT SUM(ol.sous_total)
        FROM order_line ol
        WHERE ol.id_order = o.id
    ), 0) AS INTEGER),
    o.status
FROM orders o;

DROP TABLE orders;

ALTER TABLE orders_new RENAME TO orders;

COMMIT;

PRAGMA foreign_keys = ON;