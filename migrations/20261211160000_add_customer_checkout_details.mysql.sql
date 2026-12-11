ALTER TABLE `customer`
    ADD COLUMN `email` VARCHAR(255) NULL,
    ADD COLUMN `user_id` INT UNSIGNED NULL,
    ADD UNIQUE KEY `idx_customer_user_id` (`user_id`),
    ADD CONSTRAINT `fk_customer_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL;
