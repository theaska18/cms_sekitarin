-- Requester rating for a completed automatic driver job.
ALTER TABLE "sek_broadcast_job"
    ADD COLUMN IF NOT EXISTS "rating" smallint,
    ADD COLUMN IF NOT EXISTS "rating_body" varchar(500),
    ADD COLUMN IF NOT EXISTS "rated_at" timestamp(0) without time zone;
