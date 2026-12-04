ALTER TABLE `sek_account`
    ADD COLUMN `business_docs_purged_at` datetime DEFAULT NULL,
    ADD COLUMN `destination_mismatch_count` int NOT NULL DEFAULT 0;

ALTER TABLE `sek_chat_order`
    ADD COLUMN `client_distance_m` int DEFAULT NULL,
    ADD COLUMN `route_mismatch` tinyint(1) NOT NULL DEFAULT 0,
    ADD COLUMN `destination_reported` tinyint(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS `sek_account_trust_event` (
    `event_id` bigint NOT NULL AUTO_INCREMENT,
    `account_id` bigint NOT NULL,
    `actor_user_id` bigint DEFAULT NULL,
    `action` varchar(32) NOT NULL,
    `notes` varchar(255) DEFAULT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`event_id`),
    KEY `idx_sek_account_trust_account` (`account_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `sys_tenant_menu` (`tenant_id`, `menu_code`)
    SELECT `tenant_id`, 'sek_gps_blocks' FROM `sys_tenant`;

INSERT IGNORE INTO `sys_tenant_menu_access` (`tenant_menu_id`, `access_code`)
    SELECT `tenant_menu_id`, 'sek_gps_blocks_update'
        FROM `sys_tenant_menu`
        WHERE `menu_code` = 'sek_gps_blocks';

INSERT IGNORE INTO `app_role_menu` (`role_id`, `menu_code`)
    SELECT `role_id`, 'sek_gps_blocks' FROM `app_role`;

INSERT IGNORE INTO `app_role_menu_access` (`role_menu_id`, `access_code`)
    SELECT `role_menu_id`, 'sek_gps_blocks_update'
        FROM `app_role_menu`
        WHERE `menu_code` = 'sek_gps_blocks';
