-- Sekitar AI configuration and automatic identity verification.
--
-- One configuration per tenant. The API key is stored encrypted (AES-256-GCM)
-- and only exposed masked in the CMS. When `verify_enabled` is on and the
-- provider is reachable, a new identity submission is reviewed by the model;
-- errors fall back to the existing manual review flow.

CREATE TABLE IF NOT EXISTS `sek_ai_config` (
    `config_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `tenant_id` bigint NOT NULL,
    `provider` varchar(32) NOT NULL DEFAULT 'custom',
    `api_url` varchar(255) NOT NULL DEFAULT '',
    `api_key_enc` text,
    `api_key_masked` varchar(32) DEFAULT NULL,
    `model` varchar(120) NOT NULL DEFAULT '',
    `verify_enabled` tinyint(1) NOT NULL DEFAULT 0,
    `last_check_status` varchar(24) DEFAULT NULL,
    `last_check_message` varchar(255) DEFAULT NULL,
    `last_checked_at` datetime DEFAULT NULL,
    `updated_by` bigint DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`config_id`),
    UNIQUE KEY `uk_sek_ai_config_tenant` (`tenant_id`),
    CONSTRAINT `fk_sek_ai_config_tenant` FOREIGN KEY (`tenant_id`)
        REFERENCES `sys_tenant` (`tenant_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `sek_verification`
    ADD COLUMN `ai_status` varchar(16) DEFAULT NULL AFTER `documents_purged_at`,
    ADD COLUMN `ai_score` decimal(4,3) DEFAULT NULL AFTER `ai_status`,
    ADD COLUMN `ai_model` varchar(120) DEFAULT NULL AFTER `ai_score`,
    ADD COLUMN `ai_reason` varchar(255) DEFAULT NULL AFTER `ai_model`,
    ADD COLUMN `ai_checked_at` datetime DEFAULT NULL AFTER `ai_reason`;

-- Role menu access: give existing roles the new menu; admins can narrow it in
-- Role → Menu Access.
INSERT IGNORE INTO `app_role_menu` (`role_id`, `menu_code`)
    SELECT `role_id`, 'sek_ai_config' FROM `app_role`;

INSERT IGNORE INTO `app_role_menu_access` (`role_menu_id`, `access_code`)
    SELECT `role_menu_id`, 'sek_ai_config_update' FROM `app_role_menu`
        WHERE `menu_code` = 'sek_ai_config';

-- Tenant menu access: mirror the tenants that already see the user menu.
INSERT IGNORE INTO `sys_tenant_menu` (`tenant_id`, `menu_code`)
    SELECT `tenant_id`, 'sek_ai_config' FROM `sys_tenant_menu`
        WHERE `menu_code` = 'app_user';

INSERT IGNORE INTO `sys_tenant_menu_access` (`tenant_menu_id`, `access_code`)
    SELECT `tenant_menu_id`, 'sek_ai_config_update' FROM `sys_tenant_menu`
        WHERE `menu_code` = 'sek_ai_config';
