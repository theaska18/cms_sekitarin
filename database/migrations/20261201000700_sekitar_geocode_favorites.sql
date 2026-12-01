-- Free geocoding cache (Photon/Nominatim) and per-user favourite points.
CREATE TABLE `sek_geocode_cache` (
    `cache_key` char(64) NOT NULL,
    `payload` mediumtext NOT NULL,
    `expires_at` datetime NOT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`cache_key`),
    KEY `idx_sek_geocode_expiry` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `sek_favorite_place` (
    `favorite_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL,
    `name` varchar(80) NOT NULL,
    `address` varchar(255) DEFAULT NULL,
    `lat` decimal(10,7) NOT NULL,
    `lng` decimal(10,7) NOT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`favorite_id`),
    KEY `idx_sek_favorite_user` (`user_id`, `created_at`),
    CONSTRAINT `fk_sek_favorite_user` FOREIGN KEY (`user_id`)
        REFERENCES `sek_user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
