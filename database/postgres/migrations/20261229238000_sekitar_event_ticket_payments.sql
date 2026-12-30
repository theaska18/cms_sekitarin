-- Online payment for event tickets (Duitku).
ALTER TABLE "sek_event_ticket" ADD COLUMN IF NOT EXISTS "payment_status" varchar(12) NOT NULL DEFAULT 'unpaid';
ALTER TABLE "sek_event_ticket" ADD COLUMN IF NOT EXISTS "payment_channel" varchar(20);
ALTER TABLE "sek_event_ticket" ADD COLUMN IF NOT EXISTS "paid_at" timestamp(0) without time zone;
UPDATE "sek_event_ticket" SET "payment_status" = 'paid' WHERE "total" <= 0 AND "payment_status" = 'unpaid';
ALTER TABLE "sek_payment" ADD COLUMN IF NOT EXISTS "event_ticket_id" bigint;
CREATE INDEX IF NOT EXISTS "idx_sek_payment_event_ticket" ON "sek_payment" ("event_ticket_id");
