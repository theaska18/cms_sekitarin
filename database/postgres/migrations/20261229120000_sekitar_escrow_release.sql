-- Buyer confirmation / auto-release for marketplace escrow (transfer orders).
ALTER TABLE "sek_order" ADD COLUMN IF NOT EXISTS "escrow_released_at" timestamp(0);
UPDATE "sek_order" SET "escrow_released_at" = COALESCE("completed_at", "updated_at")
WHERE "status" = 'completed' AND "escrow_released_at" IS NULL;
