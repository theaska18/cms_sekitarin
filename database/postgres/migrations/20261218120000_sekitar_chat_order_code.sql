-- Public order code for driver chat orders.
ALTER TABLE "sek_chat_order" ADD COLUMN IF NOT EXISTS "code" character varying(40);
UPDATE "sek_chat_order"
SET "code" = 'ORD-' || to_char("created_at", 'YYMMDD') || '-' ||
    upper(substr(md5('chat-order-' || "order_id"::text), 1, 6))
WHERE "code" IS NULL OR "code" = '';
CREATE UNIQUE INDEX IF NOT EXISTS "sek_chat_order_code_key" ON "sek_chat_order" ("code");
