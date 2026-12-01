-- Privacy hardening for identity verification.
--
-- * NIK is no longer stored in plaintext (`nik_enc` holds an AES-256 bundle;
--   `nik` is kept nullable only for legacy rows and is cleared on write).
-- * Documents can be purged independently of the submission: the media
--   foreign keys become nullable and SET NULL, so retention deletes the files
--   and rows without losing the approval/audit trail.
-- * Consent scope `identity` and audit actions for document views/purges.

ALTER TABLE `sek_consent`
    MODIFY `scope` ENUM('location','notifications','marketing','identity')
        NOT NULL;

ALTER TABLE `sek_verification`
    DROP FOREIGN KEY `fk_sek_verification_ktp`,
    DROP FOREIGN KEY `fk_sek_verification_selfie`;

ALTER TABLE `sek_verification`
    MODIFY `nik` varchar(16) DEFAULT NULL,
    MODIFY `ktp_media_id` bigint unsigned DEFAULT NULL,
    MODIFY `selfie_media_id` bigint unsigned DEFAULT NULL,
    ADD COLUMN `nik_enc` text DEFAULT NULL AFTER `nik`,
    ADD COLUMN `documents_purged_at` datetime DEFAULT NULL AFTER `updated_at`,
    ADD CONSTRAINT `fk_sek_verification_ktp` FOREIGN KEY (`ktp_media_id`)
        REFERENCES `sek_media` (`media_id`) ON DELETE SET NULL ON UPDATE CASCADE,
    ADD CONSTRAINT `fk_sek_verification_selfie` FOREIGN KEY (`selfie_media_id`)
        REFERENCES `sek_media` (`media_id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `sek_verification_event`
    MODIFY `action` ENUM('submitted','viewed','media_viewed','approved','rejected','revoked','purged')
        NOT NULL;
