ALTER TABLE "sek_review"
    ADD COLUMN IF NOT EXISTS "hidden_at" timestamp(0),
    ADD COLUMN IF NOT EXISTS "hidden_by" bigint;

INSERT INTO "sys_tenant_menu" ("tenant_id", "menu_code")
    SELECT "tenant_id", m.code FROM "sys_tenant"
    CROSS JOIN (VALUES
        ('sek_overview'), ('sek_orders'), ('sek_ai_queue'), ('sek_push_queue'),
        ('sek_calls'), ('sek_reviews'), ('sek_media_admin'),
        ('sek_app_release'), ('sek_broadcast')
    ) AS m(code)
    ON CONFLICT ("tenant_id", "menu_code") DO NOTHING;

INSERT INTO "sys_tenant_menu_access" ("tenant_menu_id", "access_code")
    SELECT tm."tenant_menu_id", m.access_code
        FROM "sys_tenant_menu" tm
        JOIN (VALUES
            ('sek_orders', 'sek_orders_update'),
            ('sek_ai_queue', 'sek_ai_queue_update'),
            ('sek_push_queue', 'sek_push_queue_update'),
            ('sek_calls', 'sek_calls_update'),
            ('sek_reviews', 'sek_reviews_update'),
            ('sek_media_admin', 'sek_media_admin_update'),
            ('sek_app_release', 'sek_app_release_update'),
            ('sek_broadcast', 'sek_broadcast_update')
        ) AS m(menu_code, access_code) ON m.menu_code = tm."menu_code"
    ON CONFLICT ("tenant_menu_id", "access_code") DO NOTHING;

INSERT INTO "app_role_menu" ("role_id", "menu_code")
    SELECT r."role_id", m.code FROM "app_role" r
    CROSS JOIN (VALUES
        ('sek_overview'), ('sek_orders'), ('sek_ai_queue'), ('sek_push_queue'),
        ('sek_calls'), ('sek_reviews'), ('sek_media_admin'),
        ('sek_app_release'), ('sek_broadcast')
    ) AS m(code)
    ON CONFLICT ("role_id", "menu_code") DO NOTHING;

INSERT INTO "app_role_menu_access" ("role_menu_id", "access_code")
    SELECT rm."role_menu_id", m.access_code
        FROM "app_role_menu" rm
        JOIN (VALUES
            ('sek_orders', 'sek_orders_update'),
            ('sek_ai_queue', 'sek_ai_queue_update'),
            ('sek_push_queue', 'sek_push_queue_update'),
            ('sek_calls', 'sek_calls_update'),
            ('sek_reviews', 'sek_reviews_update'),
            ('sek_media_admin', 'sek_media_admin_update'),
            ('sek_app_release', 'sek_app_release_update'),
            ('sek_broadcast', 'sek_broadcast_update')
        ) AS m(menu_code, access_code) ON m.menu_code = rm."menu_code"
    ON CONFLICT ("role_menu_id", "access_code") DO NOTHING;
