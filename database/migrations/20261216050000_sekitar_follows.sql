CREATE TABLE IF NOT EXISTS `sek_follow` (
    `follower_account_id` bigint unsigned NOT NULL,
    `following_account_id` bigint unsigned NOT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`follower_account_id`, `following_account_id`),
    KEY `idx_sek_follow_following` (`following_account_id`),
    CONSTRAINT `fk_sek_follow_follower` FOREIGN KEY (`follower_account_id`)
        REFERENCES `sek_account` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sek_follow_following` FOREIGN KEY (`following_account_id`)
        REFERENCES `sek_account` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
