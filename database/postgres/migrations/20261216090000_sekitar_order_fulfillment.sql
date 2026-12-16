-- Fulfillment options per non-driver business account: pickup, delivery via
-- food-courier offers (external), and self-delivery by the business (internal).
ALTER TABLE "sek_account"
    ADD COLUMN IF NOT EXISTS "fulfill_pickup" smallint NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS "fulfill_delivery" smallint NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS "fulfill_internal" smallint NOT NULL DEFAULT 0;

-- Delivery mode stored on marketplace orders ('external' or 'internal').
ALTER TABLE "sek_order"
    ADD COLUMN IF NOT EXISTS "delivery_mode" varchar(10) DEFAULT NULL;

