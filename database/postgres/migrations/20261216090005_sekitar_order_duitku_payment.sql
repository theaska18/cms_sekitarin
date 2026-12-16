-- Duitku payments for marketplace orders (Sek_orders), separate from chat orders.
ALTER TABLE "sek_payment"
    ADD COLUMN IF NOT EXISTS "market_order_id" bigint DEFAULT NULL;
CREATE INDEX IF NOT EXISTS "idx_sek_payment_market_order"
    ON "sek_payment" ("market_order_id");
ALTER TABLE "sek_order"
    ADD COLUMN IF NOT EXISTS "paid_at" timestamp(0) DEFAULT NULL;
