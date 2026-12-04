ALTER TABLE "sek_account"
    ADD COLUMN IF NOT EXISTS "business_ai_status" varchar(16),
    ADD COLUMN IF NOT EXISTS "business_ai_score" numeric(4,3),
    ADD COLUMN IF NOT EXISTS "business_ai_reason" varchar(255),
    ADD COLUMN IF NOT EXISTS "business_ai_checked_at" timestamp(0);
