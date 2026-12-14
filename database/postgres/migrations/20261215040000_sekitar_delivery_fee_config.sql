ALTER TABLE "sek_ai_config"
    ADD COLUMN IF NOT EXISTS "delivery_base_fee" numeric(18,2) NOT NULL DEFAULT 5000,
    ADD COLUMN IF NOT EXISTS "delivery_per_km" numeric(18,2) NOT NULL DEFAULT 2500,
    ADD COLUMN IF NOT EXISTS "delivery_step_km" numeric(8,2) NOT NULL DEFAULT 0.5,
    ADD COLUMN IF NOT EXISTS "delivery_min_fee" numeric(18,2) NOT NULL DEFAULT 5000,
    ADD COLUMN IF NOT EXISTS "delivery_max_fee" numeric(18,2) NOT NULL DEFAULT 50000,
    ADD COLUMN IF NOT EXISTS "delivery_round_to" numeric(18,2) NOT NULL DEFAULT 500,
    ADD COLUMN IF NOT EXISTS "delivery_rush_multiplier" numeric(6,2) NOT NULL DEFAULT 1.00;

ALTER TABLE "sek_area"
    ADD COLUMN IF NOT EXISTS "delivery_fee" numeric(18,2);
