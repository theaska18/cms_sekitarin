ALTER TABLE `sek_device` ADD COLUMN `refresh_prev_hash` CHAR(64) NULL AFTER `refresh_token_hash`;
ALTER TABLE `sek_device` ADD COLUMN `refresh_rotated_at` TIMESTAMP NULL AFTER `refresh_prev_hash`;
CREATE INDEX `sek_device_idx_sek_device_refresh_prev` ON `sek_device` (`refresh_prev_hash`);
