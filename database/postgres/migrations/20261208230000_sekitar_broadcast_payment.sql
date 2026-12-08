-- Cash payment state for automatic driver jobs.
ALTER TABLE "sek_broadcast_job"
    ADD COLUMN IF NOT EXISTS "payment_method" varchar(16) NOT NULL DEFAULT 'cash',
    ADD COLUMN IF NOT EXISTS "payment_status" varchar(16) NOT NULL DEFAULT 'unpaid',
    ADD COLUMN IF NOT EXISTS "paid_at" timestamp(0) without time zone;
