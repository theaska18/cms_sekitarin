-- Broadcast jobs become chat order messages: add public code and conversation link.
ALTER TABLE "sek_broadcast_job" ADD COLUMN IF NOT EXISTS "code" character varying(40);
ALTER TABLE "sek_broadcast_job" ADD COLUMN IF NOT EXISTS "conversation_id" bigint;
UPDATE "sek_broadcast_job"
SET "code" = 'ORD-' || to_char("created_at", 'YYMMDD') || '-' ||
    upper(substr(md5('broadcast-job-' || "job_id"::text), 1, 6))
WHERE "code" IS NULL OR "code" = '';
CREATE UNIQUE INDEX IF NOT EXISTS "sek_broadcast_job_code_key" ON "sek_broadcast_job" ("code");
