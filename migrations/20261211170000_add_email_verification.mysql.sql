-- Email verification for accounts and pending email changes (MySQL).

ALTER TABLE `user`
    ADD COLUMN `email_verified_at` DATETIME NULL;

UPDATE `user` SET `email_verified_at` = CURRENT_TIMESTAMP WHERE `email_verified_at` IS NULL;

CREATE TABLE IF NOT EXISTS `email_verification` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `new_email` VARCHAR(255) NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_email_verification_token_hash` (`token_hash`),
    KEY `idx_email_verification_user_id` (`user_id`),
    CONSTRAINT `fk_email_verification_user` FOREIGN KEY (`user_id`) REFERENCES `user`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
