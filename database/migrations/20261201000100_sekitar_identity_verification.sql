-- Identity verification (manual review in the CMS).
--
-- One person = one `sek_user`: an approved identity stores a unique NIK hash,
-- and every account owned by that user inherits the verified badge.
-- The mobile domain stays separate from app_user/sys_tenant.

ALTER TABLE `sek_user`
    ADD COLUMN `identity_status` ENUM('none','pending','verified','rejected','revoked')
        NOT NULL DEFAULT 'none' AFTER `email_verified_at`,
    ADD COLUMN `identity_verified_at` DATETIME DEFAULT NULL AFTER `identity_status`,
    ADD KEY `idx_sek_user_identity` (`identity_status`);

CREATE TABLE `sek_verification` (
    `verification_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL,
    `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    `nik` varchar(16) NOT NULL,
    `nik_hash` char(64) NOT NULL,
    `nik_masked` varchar(24) NOT NULL,
    `full_name` varchar(120) NOT NULL,
    `birth_date` date DEFAULT NULL,
    `ktp_media_id` bigint unsigned NOT NULL,
    `selfie_media_id` bigint unsigned NOT NULL,
    `note` varchar(500) DEFAULT NULL,
    `reject_code` varchar(32) DEFAULT NULL,
    `reject_reason` varchar(255) DEFAULT NULL,
    `attempts` int unsigned NOT NULL DEFAULT 1,
    `submitted_at` datetime NOT NULL,
    `reviewed_at` datetime DEFAULT NULL,
    `reviewed_by` bigint unsigned DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`verification_id`),
    KEY `idx_sek_verification_user` (`user_id`, `created_at`),
    KEY `idx_sek_verification_status` (`status`, `submitted_at`),
    KEY `idx_sek_verification_nik` (`nik_hash`),
    CONSTRAINT `fk_sek_verification_user` FOREIGN KEY (`user_id`)
        REFERENCES `sek_user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sek_verification_ktp` FOREIGN KEY (`ktp_media_id`)
        REFERENCES `sek_media` (`media_id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_sek_verification_selfie` FOREIGN KEY (`selfie_media_id`)
        REFERENCES `sek_media` (`media_id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Created only on approval: the unique keys are what enforce 1 NIK = 1 user.
CREATE TABLE `sek_identity` (
    `identity_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL,
    `nik_hash` char(64) NOT NULL,
    `nik_masked` varchar(24) NOT NULL,
    `full_name` varchar(120) NOT NULL,
    `verified_at` datetime NOT NULL,
    `verified_by` bigint unsigned DEFAULT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`identity_id`),
    UNIQUE KEY `uk_sek_identity_user` (`user_id`),
    UNIQUE KEY `uk_sek_identity_nik` (`nik_hash`),
    CONSTRAINT `fk_sek_identity_user` FOREIGN KEY (`user_id`)
        REFERENCES `sek_user` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE `sek_verification_event` (
    `event_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `verification_id` bigint unsigned NOT NULL,
    `actor_user_id` bigint unsigned DEFAULT NULL,
    `action` enum('submitted','viewed','approved','rejected','revoked') NOT NULL,
    `notes` varchar(255) DEFAULT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`event_id`),
    KEY `idx_sek_verification_event` (`verification_id`, `created_at`),
    CONSTRAINT `fk_sek_verification_event` FOREIGN KEY (`verification_id`)
        REFERENCES `sek_verification` (`verification_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Show the new menu for every existing admin role; other roles can be granted
-- the access codes from Role → Menu Access.
INSERT IGNORE INTO `app_role_menu` (`role_id`, `menu_code`)
    SELECT `role_id`, 'sek_verification' FROM `app_role`;

INSERT IGNORE INTO `app_role_menu_access` (`role_menu_id`, `access_code`)
    SELECT `role_menu_id`, 'sek_verification_add' FROM `app_role_menu`
        WHERE `menu_code` = 'sek_verification';

INSERT IGNORE INTO `app_role_menu_access` (`role_menu_id`, `access_code`)
    SELECT `role_menu_id`, 'sek_verification_update' FROM `app_role_menu`
        WHERE `menu_code` = 'sek_verification';

INSERT IGNORE INTO `app_role_menu_access` (`role_menu_id`, `access_code`)
    SELECT `role_menu_id`, 'sek_verification_revoke' FROM `app_role_menu`
        WHERE `menu_code` = 'sek_verification';

-- Tenant menu access: mirror the tenants that already see the app_user menu.
INSERT IGNORE INTO `sys_tenant_menu` (`tenant_id`, `menu_code`)
    SELECT `tenant_id`, 'sek_verification' FROM `sys_tenant_menu`
        WHERE `menu_code` = 'app_user';

INSERT IGNORE INTO `sys_tenant_menu_access` (`tenant_menu_id`, `access_code`)
    SELECT `tenant_menu_id`, 'sek_verification_add' FROM `sys_tenant_menu`
        WHERE `menu_code` = 'sek_verification';

INSERT IGNORE INTO `sys_tenant_menu_access` (`tenant_menu_id`, `access_code`)
    SELECT `tenant_menu_id`, 'sek_verification_update' FROM `sys_tenant_menu`
        WHERE `menu_code` = 'sek_verification';

INSERT IGNORE INTO `sys_tenant_menu_access` (`tenant_menu_id`, `access_code`)
    SELECT `tenant_menu_id`, 'sek_verification_revoke' FROM `sys_tenant_menu`
        WHERE `menu_code` = 'sek_verification';
