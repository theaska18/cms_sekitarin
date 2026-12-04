ALTER TABLE `sek_account`
    ADD COLUMN `business_verify_status` varchar(16) NOT NULL DEFAULT 'none' AFTER `verified_at`,
    ADD COLUMN `business_verified_at` datetime DEFAULT NULL AFTER `business_verify_status`,
    ADD COLUMN `business_verify_note` varchar(255) DEFAULT NULL AFTER `business_verified_at`,
    ADD COLUMN `stnk_media_id` bigint DEFAULT NULL AFTER `business_verify_note`,
    ADD COLUMN `vehicle_photo_media_id` bigint DEFAULT NULL AFTER `stnk_media_id`,
    ADD COLUMN `vehicle_selfie_media_id` bigint DEFAULT NULL AFTER `vehicle_photo_media_id`,
    ADD COLUMN `business_verify_submitted_at` datetime DEFAULT NULL AFTER `vehicle_selfie_media_id`,
    ADD COLUMN `business_reviewed_by` bigint DEFAULT NULL AFTER `business_verify_submitted_at`,
    ADD COLUMN `location_suspect` tinyint(1) NOT NULL DEFAULT 0 AFTER `business_reviewed_by`;

UPDATE `sek_account` SET `verified_at` = NULL WHERE `type_code` <> 'personal';
