-- Optional TOTP two-factor authentication for app users (with backup codes).
ALTER TABLE "sek_user" ADD COLUMN IF NOT EXISTS "totp_secret" varchar(64);
ALTER TABLE "sek_user" ADD COLUMN IF NOT EXISTS "totp_enabled" integer NOT NULL DEFAULT 0;
ALTER TABLE "sek_user" ADD COLUMN IF NOT EXISTS "totp_backup_codes" text;
