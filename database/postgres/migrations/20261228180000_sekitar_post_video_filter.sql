-- Optional visual filter for video posts / Reels.
ALTER TABLE "sek_post" ADD COLUMN IF NOT EXISTS "filter" varchar(16) NOT NULL DEFAULT 'none';
