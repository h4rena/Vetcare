CREATE TABLE IF NOT EXISTS consultation (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_customer INTEGER NOT NULL,
    id_animal INTEGER NOT NULL,
    date_souhaitee DATE NOT NULL,
    motif TEXT NOT NULL,
    status VARCHAR(20) NOT NULL CHECK (status IN ('demandée', 'confirmée', 'annulée', 'terminée')),
    notes TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_customer) REFERENCES customer(id),
    FOREIGN KEY (id_animal) REFERENCES animal(id)
);

CREATE INDEX IF NOT EXISTS idx_consultation_customer ON consultation(id_customer);
CREATE INDEX IF NOT EXISTS idx_consultation_status ON consultation(status);
