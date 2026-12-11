-- Core clinic schema (MySQL).
-- Timestamped so it runs before consultation / seed migrations.

CREATE TABLE IF NOT EXISTS `role` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `libelle` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `user` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `role_id` INT UNSIGNED NOT NULL,
    `nom` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `mot_de_passe` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_email` (`email`),
    KEY `idx_user_role` (`role_id`),
    CONSTRAINT `fk_user_role` FOREIGN KEY (`role_id`) REFERENCES `role`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `customer` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nom` VARCHAR(255) NOT NULL,
    `prenom` VARCHAR(255) NOT NULL,
    `num` VARCHAR(20) NOT NULL,
    `adresse` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `race` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `libelle` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `type_animal` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_race` INT UNSIGNED NOT NULL,
    `libelle` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_type_animal_race` (`id_race`),
    CONSTRAINT `fk_type_animal_race` FOREIGN KEY (`id_race`) REFERENCES `race`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `animal` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_type_animal` INT UNSIGNED NOT NULL,
    `nom` VARCHAR(255) NOT NULL,
    `date_naissance` DATE NOT NULL,
    `poids` DECIMAL(10, 2) NOT NULL,
    `sexe` VARCHAR(10) NULL,
    PRIMARY KEY (`id`),
    KEY `idx_animal_type` (`id_type_animal`),
    CONSTRAINT `fk_animal_type` FOREIGN KEY (`id_type_animal`) REFERENCES `type_animal`(`id`),
    CONSTRAINT `chk_animal_sexe` CHECK (`sexe` IN ('M', 'F'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `animal_customer` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_animal` INT UNSIGNED NOT NULL,
    `id_customer` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_animal_customer_animal` (`id_animal`),
    KEY `idx_animal_customer_customer` (`id_customer`),
    CONSTRAINT `fk_animal_customer_animal` FOREIGN KEY (`id_animal`) REFERENCES `animal`(`id`),
    CONSTRAINT `fk_animal_customer_customer` FOREIGN KEY (`id_customer`) REFERENCES `customer`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `category` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `libelle` VARCHAR(255) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `product` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_category` INT UNSIGNED NOT NULL,
    `libelle` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `prix_unitaire` DECIMAL(10, 2) NOT NULL,
    `image` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    KEY `idx_product_category` (`id_category`),
    CONSTRAINT `fk_product_category` FOREIGN KEY (`id_category`) REFERENCES `category`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_customer` INT UNSIGNED NOT NULL,
    `date_commande` DATE NOT NULL,
    `status` VARCHAR(20) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_orders_customer` (`id_customer`),
    KEY `idx_orders_status` (`status`),
    CONSTRAINT `fk_orders_customer` FOREIGN KEY (`id_customer`) REFERENCES `customer`(`id`),
    CONSTRAINT `chk_orders_status` CHECK (`status` IN ('en cours', 'expédiée', 'livrée', 'annulée'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `order_line` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_order` INT UNSIGNED NOT NULL,
    `id_product` INT UNSIGNED NOT NULL,
    `quantite` INT NOT NULL,
    `prix_unitaire` DECIMAL(10, 2) NOT NULL,
    `sous_total` DECIMAL(10, 2) NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_order_line_order` (`id_order`),
    KEY `idx_order_line_product` (`id_product`),
    CONSTRAINT `fk_order_line_order` FOREIGN KEY (`id_order`) REFERENCES `orders`(`id`),
    CONSTRAINT `fk_order_line_product` FOREIGN KEY (`id_product`) REFERENCES `product`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `password_reset` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_password_reset_token_hash` (`token_hash`),
    KEY `idx_password_reset_user` (`user_id`),
    CONSTRAINT `fk_password_reset_user` FOREIGN KEY (`user_id`) REFERENCES `user`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
