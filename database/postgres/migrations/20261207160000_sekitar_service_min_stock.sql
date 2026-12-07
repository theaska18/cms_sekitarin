-- Catalog item activity, low-stock threshold, and minimum order quantity.
ALTER TABLE "sek_service"
    ADD COLUMN IF NOT EXISTS "stock_min" integer;
ALTER TABLE "sek_service"
    ADD COLUMN IF NOT EXISTS "min_order" integer NOT NULL DEFAULT 1;
