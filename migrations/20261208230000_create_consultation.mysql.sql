CREATE TABLE IF NOT EXISTS consultation (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_customer INT NOT NULL,
    id_animal INT NOT NULL,
    date_souhaitee DATE NOT NULL,
    motif TEXT NOT NULL,
    status VARCHAR(20) NOT NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_consultation_customer (id_customer),
    KEY idx_consultation_status (status),
    CONSTRAINT fk_consultation_customer FOREIGN KEY (id_customer) REFERENCES customer(id),
    CONSTRAINT fk_consultation_animal FOREIGN KEY (id_animal) REFERENCES animal(id),
    CONSTRAINT chk_consultation_status CHECK (status IN ('demandée', 'confirmée', 'annulée', 'terminée'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
