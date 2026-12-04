-- Sidebar menu for driver/business verification (MySQL).
INSERT IGNORE INTO `sys_tenant_menu` (`tenant_id`, `menu_code`)
    SELECT `tenant_id`, 'sek_business_verification' FROM `sys_tenant`;

INSERT IGNORE INTO `sys_tenant_menu_access` (`tenant_menu_id`, `access_code`)
    SELECT `tenant_menu_id`, 'sek_verification_update'
        FROM `sys_tenant_menu`
        WHERE `menu_code` = 'sek_business_verification';

INSERT IGNORE INTO `app_role_menu` (`role_id`, `menu_code`)
    SELECT `role_id`, 'sek_business_verification' FROM `app_role`;

INSERT IGNORE INTO `app_role_menu_access` (`role_menu_id`, `access_code`)
    SELECT `role_menu_id`, 'sek_verification_update'
        FROM `app_role_menu`
        WHERE `menu_code` = 'sek_business_verification';
