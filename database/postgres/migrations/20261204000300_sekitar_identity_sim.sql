ALTER TABLE "sek_verification"
    ADD COLUMN IF NOT EXISTS "document_type" varchar(16) NOT NULL DEFAULT 'ktp';
ALTER TABLE "sek_identity"
    ADD COLUMN IF NOT EXISTS "document_type" varchar(16) NOT NULL DEFAULT 'ktp';
