-- Chat-based ride/service orders between a requester and a driver account.
ALTER TABLE `sek_account`
    ADD COLUMN `country_code` char(2) NOT NULL DEFAULT 'ID' AFTER `service_radius_m`,
    ADD COLUMN `currency_code` char(3) NOT NULL DEFAULT 'IDR' AFTER `country_code`;

CREATE TABLE `sek_chat_order` (
    `order_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `conversation_id` bigint unsigned NOT NULL,
    `requester_user_id` bigint unsigned NOT NULL,
    `requester_account_id` bigint unsigned NOT NULL,
    `driver_account_id` bigint unsigned NOT NULL,
    `start_label` varchar(255) DEFAULT NULL,
    `start_lat` decimal(10,7) NOT NULL,
    `start_lng` decimal(10,7) NOT NULL,
    `start_mode` enum('current','picked') NOT NULL DEFAULT 'picked',
    `end_label` varchar(255) DEFAULT NULL,
    `end_lat` decimal(10,7) NOT NULL,
    `end_lng` decimal(10,7) NOT NULL,
    `distance_m` int unsigned NOT NULL DEFAULT 0,
    `duration_s` int unsigned NOT NULL DEFAULT 0,
    `currency_code` char(3) NOT NULL DEFAULT 'IDR',
    `requester_price` bigint unsigned DEFAULT NULL,
    `driver_price` bigint unsigned DEFAULT NULL,
    `price_locked` tinyint(1) NOT NULL DEFAULT 0,
    `status` enum('mengirim','terkirim','ditawar','disetujui','batal_diminta','dibatalkan','selesai') NOT NULL DEFAULT 'mengirim',
    `cancel_reason` varchar(255) DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    `accepted_at` datetime DEFAULT NULL,
    `finished_at` datetime DEFAULT NULL,
    PRIMARY KEY (`order_id`),
    KEY `idx_sek_chat_order_conv` (`conversation_id`, `created_at`),
    KEY `idx_sek_chat_order_driver` (`driver_account_id`, `status`),
    KEY `idx_sek_chat_order_requester` (`requester_user_id`, `status`),
    CONSTRAINT `fk_sek_chat_order_conv` FOREIGN KEY (`conversation_id`)
        REFERENCES `sek_conversation` (`conversation_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sek_chat_order_requester` FOREIGN KEY (`requester_account_id`)
        REFERENCES `sek_account` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sek_chat_order_driver` FOREIGN KEY (`driver_account_id`)
        REFERENCES `sek_account` (`account_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
