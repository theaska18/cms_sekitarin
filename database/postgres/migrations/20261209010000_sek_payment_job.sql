-- Duitku payments for automatic driver jobs (broadcast) reuse sek_payment.
ALTER TABLE "sek_payment" ADD COLUMN IF NOT EXISTS "job_id" bigint;
CREATE INDEX IF NOT EXISTS "idx_sek_payment_job" ON "sek_payment" ("job_id");
