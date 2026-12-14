CREATE TABLE IF NOT EXISTS `sek_delivery_zone` (
    `zone_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `country_code` varchar(2) NOT NULL,
    `region_name` varchar(120) NOT NULL DEFAULT '',
    `city_name` varchar(120) NOT NULL DEFAULT '',
    `base_fee` decimal(18,2) NOT NULL DEFAULT 5000.00,
    `per_km` decimal(18,2) NOT NULL DEFAULT 2500.00,
    `step_km` decimal(8,2) NOT NULL DEFAULT 0.50,
    `min_fee` decimal(18,2) NOT NULL DEFAULT 5000.00,
    `max_fee` decimal(18,2) NOT NULL DEFAULT 50000.00,
    `round_to` decimal(18,2) NOT NULL DEFAULT 500.00,
    `rush_multiplier` decimal(6,2) NOT NULL DEFAULT 1.00,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`zone_id`),
    UNIQUE KEY `sek_delivery_zone_uk` (`country_code`, `region_name`, `city_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `sek_delivery_zone`
    (`country_code`, `region_name`, `city_name`, `base_fee`, `per_km`, `step_km`,
     `min_fee`, `max_fee`, `round_to`, `rush_multiplier`, `is_active`, `created_at`, `updated_at`)
SELECT 'ID', '', '',
    COALESCE((SELECT `delivery_base_fee` FROM `sek_ai_config` ORDER BY `config_id` LIMIT 1), 5000),
    COALESCE((SELECT `delivery_per_km` FROM `sek_ai_config` ORDER BY `config_id` LIMIT 1), 2500),
    COALESCE((SELECT `delivery_step_km` FROM `sek_ai_config` ORDER BY `config_id` LIMIT 1), 0.50),
    COALESCE((SELECT `delivery_min_fee` FROM `sek_ai_config` ORDER BY `config_id` LIMIT 1), 5000),
    COALESCE((SELECT `delivery_max_fee` FROM `sek_ai_config` ORDER BY `config_id` LIMIT 1), 50000),
    COALESCE((SELECT `delivery_round_to` FROM `sek_ai_config` ORDER BY `config_id` LIMIT 1), 500),
    COALESCE((SELECT `delivery_rush_multiplier` FROM `sek_ai_config` ORDER BY `config_id` LIMIT 1), 1.00),
    1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sek_delivery_zone` WHERE `country_code` = 'ID' AND `region_name` = '' AND `city_name` = '');
