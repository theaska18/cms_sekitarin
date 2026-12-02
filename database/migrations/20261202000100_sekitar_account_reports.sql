-- Account reports menu for the CMS (report table itself already exists).
INSERT IGNORE INTO `app_role_menu` (`role_id`, `menu_code`)
    SELECT `role_id`, 'sek_reports' FROM `app_role`;

INSERT IGNORE INTO `app_role_menu_access` (`role_menu_id`, `access_code`)
    SELECT `role_menu_id`, 'sek_reports_update' FROM `app_role_menu`
        WHERE `menu_code` = 'sek_reports';

INSERT IGNORE INTO `sys_tenant_menu` (`tenant_id`, `menu_code`)
    SELECT `tenant_id`, 'sek_reports' FROM `sys_tenant_menu`
        WHERE `menu_code` = 'app_user';
