ALTER TABLE `sek_live`
    ADD COLUMN `cover_media_id` bigint DEFAULT NULL,
    ADD COLUMN `comments_enabled` tinyint(1) NOT NULL DEFAULT 1,
    ADD COLUMN `visibility` varchar(16) NOT NULL DEFAULT 'public';
