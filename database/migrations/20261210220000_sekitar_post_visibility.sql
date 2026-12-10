ALTER TABLE "sek_post"
  ADD COLUMN IF NOT EXISTS "visibility" varchar(10) NOT NULL DEFAULT 'nearby';
