-- Commission and payout bookkeeping for automatic driver jobs.
ALTER TABLE "sek_broadcast_job" ADD COLUMN IF NOT EXISTS "platform_fee" bigint NOT NULL DEFAULT 0;
ALTER TABLE "sek_broadcast_job" ADD COLUMN IF NOT EXISTS "payout_status" varchar(16) NOT NULL DEFAULT 'pending';
CREATE INDEX IF NOT EXISTS "idx_sek_broadcast_job_payout" ON "sek_broadcast_job" ("driver_account_id", "payout_status");
