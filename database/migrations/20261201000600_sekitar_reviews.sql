-- Ratings and short reviews for business accounts.
CREATE TABLE `sek_review` (
    `review_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `account_id` bigint unsigned NOT NULL,
    `user_id` bigint unsigned NOT NULL,
    `rating` tinyint unsigned NOT NULL,
    `body` varchar(500) DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`review_id`),
    UNIQUE KEY `uk_sek_review_user` (`account_id`, `user_id`),
    KEY `idx_sek_review_account` (`account_id`, `created_at`),
    CONSTRAINT `fk_sek_review_account` FOREIGN KEY (`account_id`)
        REFERENCES `sek_account` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sek_review_user` FOREIGN KEY (`user_id`)
        REFERENCES `sek_user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
