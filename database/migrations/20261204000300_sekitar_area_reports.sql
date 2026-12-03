-- Reports for map areas (wrong name, demolished/renamed building, wrong pin).
CREATE TABLE IF NOT EXISTS `sek_area_report` (
    `report_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `area_id` bigint unsigned NOT NULL,
    `user_id` bigint unsigned NOT NULL,
    `account_id` bigint unsigned DEFAULT NULL,
    `reason` enum('name','missing','location','other') NOT NULL DEFAULT 'other',
    `note` varchar(500) DEFAULT NULL,
    `status` enum('open','resolved') NOT NULL DEFAULT 'open',
    `created_at` datetime NOT NULL,
    `resolved_at` datetime DEFAULT NULL,
    `resolved_by` bigint unsigned DEFAULT NULL,
    PRIMARY KEY (`report_id`),
    KEY `idx_sek_area_report_area` (`area_id`, `status`, `created_at`),
    KEY `idx_sek_area_report_status` (`status`, `created_at`),
    CONSTRAINT `fk_sek_area_report_area` FOREIGN KEY (`area_id`)
        REFERENCES `sek_area` (`area_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sek_area_report_user` FOREIGN KEY (`user_id`)
        REFERENCES `sek_user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
