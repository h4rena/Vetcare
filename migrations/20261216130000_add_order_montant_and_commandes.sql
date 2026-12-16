-- Orders already exists from the core migration: add the missing amount column,
-- compute it from order lines, then project orders into the TP commandes table.
-- Do not recreate orders here: that would break the existing CHECK constraint,
-- the soft-delete index and the foreign keys.

ALTER TABLE orders ADD COLUMN montant DECIMAL(10, 2) NOT NULL DEFAULT 0;

UPDATE orders
SET montant = COALESCE((
    SELECT SUM(ol.sous_total)
    FROM order_line ol
    WHERE ol.id_order = orders.id
), 0);

CREATE TABLE IF NOT EXISTS commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client TEXT NOT NULL,
    montant INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'en_attente',
    date_cmd TEXT NOT NULL
);

INSERT INTO commandes (id, client, montant, statut, date_cmd)
SELECT
    o.id,
    TRIM(c.prenom || ' ' || c.nom),
    CAST(ROUND(o.montant) AS INTEGER),
    CASE
        WHEN o.status IN ('en cours', 'en attente', 'en_attente', 'en-cours') THEN 'en_attente'
        WHEN o.status IN (
            'expédiée', 'expediee', 'expédié', 'expedie',
            'livrée', 'livree', 'payee', 'payée', 'payé', 'paye'
        ) THEN 'payee'
        WHEN o.status IN ('annulée', 'annulee', 'annulé', 'annule') THEN 'annulee'
        ELSE 'en_attente'
    END,
    date(o.date_commande)
FROM orders o
INNER JOIN customer c ON c.id = o.id_customer
WHERE NOT EXISTS (SELECT 1 FROM commandes cmd WHERE cmd.id = o.id);
