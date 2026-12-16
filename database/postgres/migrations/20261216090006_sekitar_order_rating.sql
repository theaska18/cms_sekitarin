-- Marketplace order rating from the customer after completion.
ALTER TABLE "sek_order"
    ADD COLUMN IF NOT EXISTS "rating" smallint DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS "rating_body" varchar(500) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS "rated_at" timestamp(0) DEFAULT NULL;
