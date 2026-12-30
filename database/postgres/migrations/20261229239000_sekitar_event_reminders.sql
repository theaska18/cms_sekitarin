-- Event start reminders.
CREATE TABLE IF NOT EXISTS "sek_event_reminder" (
  "event_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "created_at" timestamp(0) without time zone NOT NULL,
  PRIMARY KEY ("event_id", "user_id")
);
CREATE INDEX IF NOT EXISTS "sek_event_reminder_user_idx" ON "sek_event_reminder" ("user_id");
ALTER TABLE "sek_event" ADD COLUMN IF NOT EXISTS "reminder_sent_at" timestamp(0) without time zone;
