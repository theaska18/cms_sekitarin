ALTER TABLE `sek_review`
    ADD COLUMN `hidden_at` datetime DEFAULT NULL,
    ADD COLUMN `hidden_by` bigint DEFAULT NULL;

INSERT IGNORE INTO `sys_tenant_menu` (`tenant_id`, `menu_code`)
    SELECT t.`tenant_id`, m.`code` FROM `sys_tenant` t
    CROSS JOIN (
        SELECT 'sek_overview' AS `code` UNION ALL SELECT 'sek_orders' UNION ALL
        SELECT 'sek_ai_queue' UNION ALL SELECT 'sek_push_queue' UNION ALL
        SELECT 'sek_calls' UNION ALL SELECT 'sek_reviews' UNION ALL
        SELECT 'sek_media_admin' UNION ALL SELECT 'sek_app_release' UNION ALL
        SELECT 'sek_broadcast'
    ) m;

INSERT IGNORE INTO `sys_tenant_menu_access` (`tenant_menu_id`, `access_code`)
    SELECT tm.`tenant_menu_id`, m.`access_code`
        FROM `sys_tenant_menu` tm
        JOIN (
            SELECT 'sek_orders' AS `menu_code`, 'sek_orders_update' AS `access_code` UNION ALL
            SELECT 'sek_ai_queue', 'sek_ai_queue_update' UNION ALL
            SELECT 'sek_push_queue', 'sek_push_queue_update' UNION ALL
            SELECT 'sek_calls', 'sek_calls_update' UNION ALL
            SELECT 'sek_reviews', 'sek_reviews_update' UNION ALL
            SELECT 'sek_media_admin', 'sek_media_admin_update' UNION ALL
            SELECT 'sek_app_release', 'sek_app_release_update' UNION ALL
            SELECT 'sek_broadcast', 'sek_broadcast_update'
        ) m ON m.`menu_code` = tm.`menu_code`;

INSERT IGNORE INTO `app_role_menu` (`role_id`, `menu_code`)
    SELECT r.`role_id`, m.`code` FROM `app_role` r
    CROSS JOIN (
        SELECT 'sek_overview' AS `code` UNION ALL SELECT 'sek_orders' UNION ALL
        SELECT 'sek_ai_queue' UNION ALL SELECT 'sek_push_queue' UNION ALL
        SELECT 'sek_calls' UNION ALL SELECT 'sek_reviews' UNION ALL
        SELECT 'sek_media_admin' UNION ALL SELECT 'sek_app_release' UNION ALL
        SELECT 'sek_broadcast'
    ) m;

INSERT IGNORE INTO `app_role_menu_access` (`role_menu_id`, `access_code`)
    SELECT rm.`role_menu_id`, m.`access_code`
        FROM `app_role_menu` rm
        JOIN (
            SELECT 'sek_orders' AS `menu_code`, 'sek_orders_update' AS `access_code` UNION ALL
            SELECT 'sek_ai_queue', 'sek_ai_queue_update' UNION ALL
            SELECT 'sek_push_queue', 'sek_push_queue_update' UNION ALL
            SELECT 'sek_calls', 'sek_calls_update' UNION ALL
            SELECT 'sek_reviews', 'sek_reviews_update' UNION ALL
            SELECT 'sek_media_admin', 'sek_media_admin_update' UNION ALL
            SELECT 'sek_app_release', 'sek_app_release_update' UNION ALL
            SELECT 'sek_broadcast', 'sek_broadcast_update'
        ) m ON m.`menu_code` = rm.`menu_code`;
