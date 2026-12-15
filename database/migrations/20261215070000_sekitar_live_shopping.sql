CREATE TABLE IF NOT EXISTS `sek_live` (
    `live_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `host_account_id` bigint NOT NULL,
    `host_user_id` bigint NOT NULL,
    `title` varchar(150) NOT NULL,
    `description` varchar(500) DEFAULT NULL,
    `stream_key` varchar(64) NOT NULL,
    `status` varchar(8) NOT NULL DEFAULT 'live',
    `viewer_count` int NOT NULL DEFAULT 0,
    `started_at` datetime NOT NULL,
    `ended_at` datetime DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`live_id`),
    UNIQUE KEY `sek_live_stream_key_uk` (`stream_key`),
    KEY `sek_live_status_idx` (`status`, `started_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sek_live_product` (
    `live_product_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `live_id` bigint NOT NULL,
    `service_id` bigint NOT NULL,
    `pinned` tinyint(1) NOT NULL DEFAULT 0,
    `sort_order` int NOT NULL DEFAULT 0,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`live_product_id`),
    UNIQUE KEY `sek_live_product_uk` (`live_id`, `service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sek_live_comment` (
    `comment_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `live_id` bigint NOT NULL,
    `user_id` bigint NOT NULL,
    `account_id` bigint DEFAULT NULL,
    `body` varchar(300) NOT NULL,
    `created_at` datetime NOT NULL,
    `deleted_at` datetime DEFAULT NULL,
    PRIMARY KEY (`comment_id`),
    KEY `sek_live_comment_live_idx` (`live_id`, `comment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sek_live_viewer` (
    `live_id` bigint NOT NULL,
    `user_id` bigint NOT NULL,
    `account_id` bigint DEFAULT NULL,
    `last_seen_at` datetime NOT NULL,
    PRIMARY KEY (`live_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `sek_order` ADD COLUMN `live_id` bigint DEFAULT NULL;
