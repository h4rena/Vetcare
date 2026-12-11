ALTER TABLE customer ADD COLUMN deleted_at TEXT NULL;
ALTER TABLE animal ADD COLUMN deleted_at TEXT NULL;
ALTER TABLE orders ADD COLUMN deleted_at TEXT NULL;

CREATE INDEX idx_customer_deleted_at ON customer(deleted_at);
CREATE INDEX idx_animal_deleted_at ON animal(deleted_at);
CREATE INDEX idx_orders_deleted_at ON orders(deleted_at);
