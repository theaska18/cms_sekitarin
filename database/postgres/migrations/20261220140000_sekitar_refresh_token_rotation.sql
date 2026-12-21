-- Rotating refresh tokens with replay/reuse detection.
ALTER TABLE "sek_device" ADD COLUMN IF NOT EXISTS "refresh_prev_hash" character(64);
ALTER TABLE "sek_device" ADD COLUMN IF NOT EXISTS "refresh_rotated_at" timestamp(0) without time zone;
CREATE INDEX IF NOT EXISTS "sek_device_idx_sek_device_refresh_prev" ON "sek_device" ("refresh_prev_hash");
