ALTER TABLE "sek_account"
    ADD COLUMN IF NOT EXISTS "location_suspect_at" timestamp(0),
    ADD COLUMN IF NOT EXISTS "location_suspect_reason" varchar(120),
    ADD COLUMN IF NOT EXISTS "location_block_until" timestamp(0),
    ADD COLUMN IF NOT EXISTS "location_block_reason" varchar(120);

ALTER TABLE "sek_ai_config"
    ADD COLUMN IF NOT EXISTS "route_url" varchar(255) NOT NULL DEFAULT '';
