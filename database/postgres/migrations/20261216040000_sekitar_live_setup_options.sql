ALTER TABLE "sek_live" ADD COLUMN IF NOT EXISTS "cover_media_id" bigint;
ALTER TABLE "sek_live" ADD COLUMN IF NOT EXISTS "comments_enabled" smallint NOT NULL DEFAULT 1;
ALTER TABLE "sek_live" ADD COLUMN IF NOT EXISTS "visibility" varchar(16) NOT NULL DEFAULT 'public';
