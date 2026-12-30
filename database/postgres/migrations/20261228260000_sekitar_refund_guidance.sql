-- Guided manual refund metadata on disputes.
ALTER TABLE "sek_order_dispute" ADD COLUMN IF NOT EXISTS "refund_status" varchar(16);
ALTER TABLE "sek_order_dispute" ADD COLUMN IF NOT EXISTS "refund_method" varchar(32);
ALTER TABLE "sek_order_dispute" ADD COLUMN IF NOT EXISTS "refund_reference" varchar(120);
ALTER TABLE "sek_order_dispute" ADD COLUMN IF NOT EXISTS "refunded_at" timestamp(0);
