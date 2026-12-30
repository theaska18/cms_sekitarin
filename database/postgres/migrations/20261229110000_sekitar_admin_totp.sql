-- TOTP two-factor authentication for CMS administrators.
ALTER TABLE "app_user" ADD COLUMN IF NOT EXISTS "totp_secret" varchar(64);
ALTER TABLE "app_user" ADD COLUMN IF NOT EXISTS "totp_enabled" integer NOT NULL DEFAULT 0;
