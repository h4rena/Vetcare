ALTER TABLE product ADD COLUMN stock_quantity INTEGER NOT NULL DEFAULT 0;
ALTER TABLE product ADD COLUMN low_stock_threshold INTEGER NOT NULL DEFAULT 5;

CREATE INDEX idx_product_low_stock
    ON product(stock_quantity, low_stock_threshold);

CREATE TABLE IF NOT EXISTS user_preference (
    user_id INTEGER PRIMARY KEY,
    locale TEXT NOT NULL DEFAULT 'fr' CHECK (locale IN ('fr', 'mg')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS checkout_request (
    idempotency_key TEXT PRIMARY KEY,
    order_id INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);
