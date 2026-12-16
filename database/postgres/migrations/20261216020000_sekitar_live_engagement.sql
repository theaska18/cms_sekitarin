ALTER TABLE "sek_live" ADD COLUMN IF NOT EXISTS "peak_viewer_count" integer NOT NULL DEFAULT 0;
ALTER TABLE "sek_live" ADD COLUMN IF NOT EXISTS "like_count" integer NOT NULL DEFAULT 0;
CREATE INDEX IF NOT EXISTS "sek_order_live_idx" ON "sek_order" ("live_id");
