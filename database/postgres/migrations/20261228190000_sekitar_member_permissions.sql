-- Granular staff permissions per business member (comma-separated keys).
ALTER TABLE "sek_account_member" ADD COLUMN IF NOT EXISTS "permissions" varchar(255);
