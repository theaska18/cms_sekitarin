ALTER TABLE "sek_ai_config"
    ADD COLUMN IF NOT EXISTS "price_enabled" smallint NOT NULL DEFAULT 0;
