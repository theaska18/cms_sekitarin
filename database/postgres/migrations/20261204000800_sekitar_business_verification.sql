ALTER TABLE "sek_account"
    ADD COLUMN IF NOT EXISTS "business_verify_status" varchar(16) NOT NULL DEFAULT 'none',
    ADD COLUMN IF NOT EXISTS "business_verified_at" timestamp(0),
    ADD COLUMN IF NOT EXISTS "business_verify_note" varchar(255),
    ADD COLUMN IF NOT EXISTS "stnk_media_id" bigint,
    ADD COLUMN IF NOT EXISTS "vehicle_photo_media_id" bigint,
    ADD COLUMN IF NOT EXISTS "vehicle_selfie_media_id" bigint,
    ADD COLUMN IF NOT EXISTS "business_verify_submitted_at" timestamp(0),
    ADD COLUMN IF NOT EXISTS "business_reviewed_by" bigint,
    ADD COLUMN IF NOT EXISTS "location_suspect" smallint NOT NULL DEFAULT 0;

UPDATE "sek_account" SET "verified_at" = NULL WHERE "type_code" <> 'personal';
