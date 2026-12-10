ALTER TABLE "sek_account"
  ADD COLUMN IF NOT EXISTS "timezone" varchar(64) NOT NULL DEFAULT 'Asia/Jakarta';

ALTER TABLE "sek_service_option"
  ADD COLUMN IF NOT EXISTS "group_name" varchar(40) NOT NULL DEFAULT '';
