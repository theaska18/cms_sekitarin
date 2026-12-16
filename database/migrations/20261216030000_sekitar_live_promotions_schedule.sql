ALTER TABLE `sek_live`
    MODIFY COLUMN `status` varchar(10) NOT NULL DEFAULT 'live',
    ADD COLUMN `scheduled_at` datetime DEFAULT NULL,
    ADD COLUMN `reminder_sent_at` datetime DEFAULT NULL;

CREATE TABLE IF NOT EXISTS `sek_live_reminder` (
    `live_id` bigint NOT NULL,
    `user_id` bigint NOT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`live_id`, `user_id`),
    KEY `sek_live_reminder_user_idx` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sek_live_flash_sale` (
    `flash_sale_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `live_id` bigint NOT NULL,
    `service_id` bigint NOT NULL,
    `discount_price` decimal(14,2) NOT NULL,
    `starts_at` datetime NOT NULL,
    `ends_at` datetime NOT NULL,
    `stock_limit` int DEFAULT NULL,
    `sold_count` int NOT NULL DEFAULT 0,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`flash_sale_id`),
    KEY `sek_live_flash_sale_live_idx` (`live_id`, `service_id`, `ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sek_live_voucher` (
    `voucher_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `live_id` bigint NOT NULL,
    `code` varchar(32) NOT NULL,
    `discount_type` varchar(10) NOT NULL,
    `discount_value` decimal(14,2) NOT NULL,
    `min_spend` decimal(14,2) NOT NULL DEFAULT 0,
    `max_discount` decimal(14,2) DEFAULT NULL,
    `quota` int NOT NULL DEFAULT 0,
    `claimed_count` int NOT NULL DEFAULT 0,
    `used_count` int NOT NULL DEFAULT 0,
    `starts_at` datetime NOT NULL,
    `ends_at` datetime DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`voucher_id`),
    UNIQUE KEY `sek_live_voucher_uk` (`live_id`, `code`),
    KEY `sek_live_voucher_live_idx` (`live_id`, `ends_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sek_live_voucher_claim` (
    `voucher_id` bigint NOT NULL,
    `user_id` bigint NOT NULL,
    `claimed_at` datetime NOT NULL,
    `used_at` datetime DEFAULT NULL,
    PRIMARY KEY (`voucher_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `sek_order`
    ADD COLUMN `discount_total` decimal(14,2) NOT NULL DEFAULT 0,
    ADD COLUMN `voucher_code` varchar(32) DEFAULT NULL;
ALTER TABLE `sek_order_item` ADD COLUMN `flash_sale_id` bigint DEFAULT NULL;
