-- Sekitar areas: admin-drawn polygons that group the businesses inside them.
--
-- One business can belong to at most one active area (CMS rejects overlapping
-- polygons). Membership is stored on `sek_account.area_id` so the map payload
-- stays a cheap column read; `area_locked` marks admin overrides that must not
-- be recalculated when an area polygon changes.

CREATE TABLE IF NOT EXISTS `sek_area` (
    `area_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(120) NOT NULL,
    `type` enum('building','area') NOT NULL DEFAULT 'building',
    `polygon` POLYGON NOT NULL SRID 4326,
    `anchor` POINT NULL SRID 4326,
    `anchor_mode` enum('auto','manual') NOT NULL DEFAULT 'auto',
    `min_lat` decimal(10,7) NOT NULL DEFAULT 0.0000000,
    `max_lat` decimal(10,7) NOT NULL DEFAULT 0.0000000,
    `min_lng` decimal(10,7) NOT NULL DEFAULT 0.0000000,
    `max_lng` decimal(10,7) NOT NULL DEFAULT 0.0000000,
    `status` enum('active','archived') NOT NULL DEFAULT 'active',
    `created_by` bigint unsigned DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`area_id`),
    KEY `idx_sek_area_status` (`status`),
    KEY `idx_sek_area_bbox` (`min_lat`, `max_lat`, `min_lng`, `max_lng`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `sek_account`
    ADD COLUMN `area_id` bigint unsigned DEFAULT NULL AFTER `cover_media_id`,
    ADD COLUMN `unit_label` varchar(60) DEFAULT NULL AFTER `area_id`,
    ADD COLUMN `area_locked` tinyint(1) NOT NULL DEFAULT 0 AFTER `unit_label`,
    ADD COLUMN `area_excluded` tinyint(1) NOT NULL DEFAULT 0 AFTER `area_locked`,
    ADD KEY `idx_sek_account_area` (`area_id`),
    ADD CONSTRAINT `fk_sek_account_area` FOREIGN KEY (`area_id`)
        REFERENCES `sek_area` (`area_id`) ON DELETE SET NULL ON UPDATE CASCADE;
