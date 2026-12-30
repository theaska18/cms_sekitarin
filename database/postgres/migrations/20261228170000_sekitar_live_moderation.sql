-- Live comment moderation: slow mode, blocked words, banned viewers.
ALTER TABLE "sek_live" ADD COLUMN IF NOT EXISTS "slow_mode_seconds" integer NOT NULL DEFAULT 0;
ALTER TABLE "sek_live" ADD COLUMN IF NOT EXISTS "blocked_words" varchar(500);
CREATE TABLE IF NOT EXISTS "sek_live_ban" (
  "live_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "banned_by" bigint,
  "created_at" timestamp(0) NOT NULL,
  PRIMARY KEY ("live_id", "user_id")
);
