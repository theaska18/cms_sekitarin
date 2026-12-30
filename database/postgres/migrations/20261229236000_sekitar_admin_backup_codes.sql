-- Backup codes for CMS admin TOTP two-factor authentication.
ALTER TABLE "app_user" ADD COLUMN IF NOT EXISTS "totp_backup_codes" text;
