INSERT INTO "sys_tenant_menu" ("tenant_id", "menu_code")
    SELECT "tenant_id", 'sek_payments' FROM "sys_tenant"
    ON CONFLICT ("tenant_id", "menu_code") DO NOTHING;

INSERT INTO "sys_tenant_menu_access" ("tenant_menu_id", "access_code")
    SELECT "tenant_menu_id", 'sek_payments_update' FROM "sys_tenant_menu"
        WHERE "menu_code" = 'sek_payments'
    ON CONFLICT ("tenant_menu_id", "access_code") DO NOTHING;

INSERT INTO "app_role_menu" ("role_id", "menu_code")
    SELECT "role_id", 'sek_payments' FROM "app_role"
    ON CONFLICT ("role_id", "menu_code") DO NOTHING;

INSERT INTO "app_role_menu_access" ("role_menu_id", "access_code")
    SELECT "role_menu_id", 'sek_payments_update' FROM "app_role_menu"
        WHERE "menu_code" = 'sek_payments'
    ON CONFLICT ("role_menu_id", "access_code") DO NOTHING;
