-- Likes for post comments.
CREATE TABLE IF NOT EXISTS `sek_post_comment_like` (
    `comment_id` bigint unsigned NOT NULL,
    `user_id` bigint unsigned NOT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`comment_id`, `user_id`),
    KEY `idx_sek_post_comment_like_user` (`user_id`),
    CONSTRAINT `fk_sek_post_comment_like_comment` FOREIGN KEY (`comment_id`)
        REFERENCES `sek_post_comment` (`comment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sek_post_comment_like_user` FOREIGN KEY (`user_id`)
        REFERENCES `sek_user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
