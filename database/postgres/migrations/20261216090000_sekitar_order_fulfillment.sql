-- Fulfillment options per non-driver business account: pickup, delivery via
-- food-courier offers (external), and delivery by the owner's internal drivers.
ALTER TABLE "sek_account"
    ADD COLUMN IF NOT EXISTS "fulfill_pickup" smallint NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS "fulfill_delivery" smallint NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS "fulfill_internal" smallint NOT NULL DEFAULT 0;

-- Delivery mode stored on marketplace orders ('external' or 'internal').
ALTER TABLE "sek_order"
    ADD COLUMN IF NOT EXISTS "delivery_mode" varchar(10) DEFAULT NULL;

-- Internal delivery jobs are only visible to driver accounts of one user.
ALTER TABLE "sek_broadcast_job"
    ADD COLUMN IF NOT EXISTS "internal_user_id" bigint DEFAULT NULL;
CREATE INDEX IF NOT EXISTS "sek_broadcast_job_internal_idx"
    ON "sek_broadcast_job" ("internal_user_id", "status");
