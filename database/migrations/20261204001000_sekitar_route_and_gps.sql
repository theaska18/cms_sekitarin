ALTER TABLE `sek_account`
    ADD COLUMN `location_suspect_at` datetime DEFAULT NULL,
    ADD COLUMN `location_suspect_reason` varchar(120) DEFAULT NULL,
    ADD COLUMN `location_block_until` datetime DEFAULT NULL,
    ADD COLUMN `location_block_reason` varchar(120) DEFAULT NULL;

ALTER TABLE `sek_ai_config`
    ADD COLUMN `route_url` varchar(255) NOT NULL DEFAULT '';
