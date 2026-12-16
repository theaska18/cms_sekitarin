ALTER TABLE `sek_live`
    ADD COLUMN `allow_join` tinyint(1) NOT NULL DEFAULT 0,
    ADD COLUMN `max_guests` int NOT NULL DEFAULT 3;

CREATE TABLE IF NOT EXISTS `sek_live_guest` (
    `guest_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `live_id` bigint NOT NULL,
    `user_id` bigint NOT NULL,
    `account_id` bigint DEFAULT NULL,
    `stream_key` varchar(64) NOT NULL,
    `status` varchar(10) NOT NULL DEFAULT 'pending',
    `joined_at` datetime NOT NULL,
    `last_seen_at` datetime NOT NULL,
    `decided_at` datetime DEFAULT NULL,
    `ended_at` datetime DEFAULT NULL,
    PRIMARY KEY (`guest_id`),
    UNIQUE KEY `sek_live_guest_stream_key_uk` (`stream_key`),
    KEY `sek_live_guest_live_idx` (`live_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
