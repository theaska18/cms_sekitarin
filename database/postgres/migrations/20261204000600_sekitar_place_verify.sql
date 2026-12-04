ALTER TABLE "sek_ai_config"
    ADD COLUMN IF NOT EXISTS "place_provider" varchar(24) NOT NULL DEFAULT 'osm',
    ADD COLUMN IF NOT EXISTS "place_api_key_enc" text,
    ADD COLUMN IF NOT EXISTS "place_api_key_masked" varchar(32);
