-- Consolidated final SQLite schema; derived from the timestamped migrations.
-- Use only with a new, empty database file.
PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

CREATE TABLE _migrations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    applied_at TEXT NOT NULL
);

CREATE TABLE animal (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_type_animal INTEGER NOT NULL,
    nom VARCHAR(255) NOT NULL,
    date_naissance DATE NOT NULL,
    poids DECIMAL(10, 2) NOT NULL,
    sexe VARCHAR(10) CHECK (sexe IN ('M', 'F')),
    deleted_at TEXT NULL,
    FOREIGN KEY (id_type_animal) REFERENCES type_animal(id)
);

CREATE TABLE animal_customer (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_animal INTEGER NOT NULL,
    id_customer INTEGER NOT NULL,
    FOREIGN KEY (id_animal) REFERENCES animal(id),
    FOREIGN KEY (id_customer) REFERENCES customer(id)
);

CREATE TABLE audit_log (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    user_email TEXT,
    action TEXT NOT NULL,
    entity_type TEXT,
    entity_id INTEGER,
    details TEXT,
    ip_address TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE SET NULL
);

CREATE TABLE category (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(255) NOT NULL
);

CREATE TABLE checkout_request (
    idempotency_key TEXT PRIMARY KEY,
    order_id INTEGER NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE TABLE consultation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_customer INTEGER NOT NULL,
    id_animal INTEGER NOT NULL,
    date_souhaitee DATE NOT NULL,
    motif TEXT NOT NULL,
    status VARCHAR(20) NOT NULL CHECK (status IN ('demandée', 'confirmée', 'annulée', 'terminée')),
    notes TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_confirmee DATETIME NULL,
    motif_annulation TEXT NULL,
    FOREIGN KEY (id_customer) REFERENCES customer(id),
    FOREIGN KEY (id_animal) REFERENCES animal(id)
);

CREATE TABLE customer (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nom VARCHAR(255) NOT NULL,
    prenom VARCHAR(255) NOT NULL,
    num VARCHAR(20) NOT NULL,
    adresse VARCHAR(255) NOT NULL,
    deleted_at TEXT NULL,
    email TEXT NULL,
    user_id INTEGER NULL REFERENCES user(id) ON DELETE SET NULL
);

CREATE TABLE email_verification (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    new_email TEXT,
    token_hash TEXT NOT NULL,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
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

CREATE TABLE order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    old_status TEXT,
    new_status TEXT NOT NULL,
    changed_by_user_id INTEGER,
    changed_by_email TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by_user_id) REFERENCES user(id) ON DELETE SET NULL
);

CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_customer INTEGER NOT NULL,
    montant DECIMAL(10, 2) NOT NULL,
    date_commande DATE NOT NULL,
    status VARCHAR(20) CHECK (status IN ('en cours', 'expédiée', 'livrée', 'annulée')) NOT NULL,
    deleted_at TEXT NULL,
    FOREIGN KEY (id_customer) REFERENCES customer(id)
);

CREATE TABLE commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    client TEXT NOT NULL,
    montant INTEGER NOT NULL,
    statut TEXT NOT NULL DEFAULT 'en_attente',
    date_cmd TEXT NOT NULL
);

CREATE TABLE password_reset (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL,
    expires_at TEXT NOT NULL,
    used_at TEXT,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
);

CREATE TABLE posts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    content TEXT,
    created_at TEXT,
    updated_at TEXT
);

CREATE TABLE product (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_category INTEGER NOT NULL,
    libelle VARCHAR(255) NOT NULL,
    description TEXT,
    prix_unitaire DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255),
    stock_quantity INTEGER NOT NULL DEFAULT 0,
    low_stock_threshold INTEGER NOT NULL DEFAULT 5,
    FOREIGN KEY (id_category) REFERENCES category(id)
);

CREATE TABLE race (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(255) NOT NULL
);

CREATE TABLE role (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    libelle VARCHAR(255) NOT NULL
);

CREATE TABLE type_animal (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_race INTEGER NOT NULL,
    libelle VARCHAR(255) NOT NULL,
    FOREIGN KEY (id_race) REFERENCES race(id)
);

CREATE TABLE user (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    role_id INTEGER NOT NULL,
    nom VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    email_verified_at TEXT,
    FOREIGN KEY (role_id) REFERENCES role(id)
);

CREATE TABLE user_preference (
    user_id INTEGER PRIMARY KEY,
    locale TEXT NOT NULL DEFAULT 'fr' CHECK (locale IN ('fr', 'mg')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1 CHECK (notifications_enabled IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
);

CREATE INDEX idx_animal_deleted_at ON animal(deleted_at);

CREATE INDEX idx_audit_log_action ON audit_log(action);

CREATE INDEX idx_audit_log_created_at ON audit_log(created_at);

CREATE INDEX idx_audit_log_user_id ON audit_log(user_id);

CREATE INDEX idx_consultation_customer ON consultation(id_customer);

CREATE INDEX idx_consultation_status ON consultation(status);

CREATE INDEX idx_customer_deleted_at ON customer(deleted_at);

CREATE UNIQUE INDEX idx_customer_user_id ON customer(user_id);

CREATE INDEX idx_email_verification_token_hash
    ON email_verification(token_hash);

CREATE INDEX idx_email_verification_user_id
    ON email_verification(user_id);

CREATE INDEX idx_order_status_history_order_id ON order_status_history(order_id);

CREATE INDEX idx_orders_deleted_at ON orders(deleted_at);

CREATE INDEX idx_password_reset_token_hash
    ON password_reset(token_hash);

CREATE INDEX idx_product_low_stock
    ON product(stock_quantity, low_stock_threshold);

COMMIT;
