-- Optional discount price for catalog items.
ALTER TABLE "sek_service"
    ADD COLUMN IF NOT EXISTS "discount_price" numeric(14,2);
