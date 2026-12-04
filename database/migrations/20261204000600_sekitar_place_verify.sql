ALTER TABLE `sek_ai_config`
    ADD COLUMN `place_provider` varchar(24) NOT NULL DEFAULT 'osm' AFTER `price_enabled`,
    ADD COLUMN `place_api_key_enc` text,
    ADD COLUMN `place_api_key_masked` varchar(32) DEFAULT NULL;
