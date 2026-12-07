-- Contact messages from the public landing page.
CREATE TABLE IF NOT EXISTS "sek_contact_message" (
    "message_id" BIGSERIAL PRIMARY KEY,
    "name" VARCHAR(120) NOT NULL,
    "email" VARCHAR(190) NOT NULL,
    "subject" VARCHAR(190) NOT NULL,
    "message" TEXT NOT NULL,
    "status" VARCHAR(20) NOT NULL DEFAULT 'new',
    "ip_address" VARCHAR(64),
    "user_agent" VARCHAR(255),
    "created_at" TIMESTAMP NOT NULL DEFAULT (now() AT TIME ZONE 'utc'),
    "updated_at" TIMESTAMP
);

CREATE INDEX IF NOT EXISTS "idx_sek_contact_message_status"
    ON "sek_contact_message" ("status", "created_at" DESC);
CREATE INDEX IF NOT EXISTS "idx_sek_contact_message_ip"
    ON "sek_contact_message" ("ip_address", "created_at" DESC);

INSERT INTO "sys_tenant_menu" ("tenant_id", "menu_code")
    SELECT "tenant_id", 'sek_contact_messages' FROM "sys_tenant"
    ON CONFLICT ("tenant_id", "menu_code") DO NOTHING;

INSERT INTO "sys_tenant_menu_access" ("tenant_menu_id", "access_code")
    SELECT "tenant_menu_id", 'sek_contact_messages_update'
        FROM "sys_tenant_menu"
        WHERE "menu_code" = 'sek_contact_messages'
    ON CONFLICT ("tenant_menu_id", "access_code") DO NOTHING;

INSERT INTO "app_role_menu" ("role_id", "menu_code")
    SELECT "role_id", 'sek_contact_messages' FROM "app_role"
    ON CONFLICT ("role_id", "menu_code") DO NOTHING;

INSERT INTO "app_role_menu_access" ("role_menu_id", "access_code")
    SELECT "role_menu_id", 'sek_contact_messages_update'
        FROM "app_role_menu"
        WHERE "menu_code" = 'sek_contact_messages'
    ON CONFLICT ("role_menu_id", "access_code") DO NOTHING;
