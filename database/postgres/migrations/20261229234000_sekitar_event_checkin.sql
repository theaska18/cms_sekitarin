-- Event ticket check-in state.
ALTER TABLE "sek_event_ticket" ADD COLUMN IF NOT EXISTS "checked_in_at" timestamp(0) without time zone;
ALTER TABLE "sek_event_ticket" ADD COLUMN IF NOT EXISTS "checked_in_by" bigint;
CREATE INDEX IF NOT EXISTS "sek_event_ticket_checkin_idx" ON "sek_event_ticket" ("event_id", "status", "checked_in_at");
