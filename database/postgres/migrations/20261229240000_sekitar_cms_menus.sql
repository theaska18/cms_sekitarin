-- CMS Operations menus: Events & Tickets, Integrations & Webhooks.
INSERT INTO "sys_tenant_menu" ("tenant_id", "menu_code")
    SELECT "tenant_id", 'sek_events_admin' FROM "sys_tenant"
    ON CONFLICT ("tenant_id", "menu_code") DO NOTHING;
INSERT INTO "app_role_menu" ("role_id", "menu_code")
    SELECT "role_id", 'sek_events_admin' FROM "app_role"
    ON CONFLICT ("role_id", "menu_code") DO NOTHING;
INSERT INTO "sys_tenant_menu" ("tenant_id", "menu_code")
    SELECT "tenant_id", 'sek_integrations_admin' FROM "sys_tenant"
    ON CONFLICT ("tenant_id", "menu_code") DO NOTHING;
INSERT INTO "app_role_menu" ("role_id", "menu_code")
    SELECT "role_id", 'sek_integrations_admin' FROM "app_role"
    ON CONFLICT ("role_id", "menu_code") DO NOTHING;
