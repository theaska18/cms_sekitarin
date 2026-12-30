-- Pickup proof and digital signatures for handover.
ALTER TABLE "sek_order" ADD COLUMN IF NOT EXISTS "pickup_proof_media_id" bigint;
ALTER TABLE "sek_order" ADD COLUMN IF NOT EXISTS "pickup_proof_note" varchar(255);
ALTER TABLE "sek_order" ADD COLUMN IF NOT EXISTS "pickup_proof_at" timestamp(0);
ALTER TABLE "sek_order" ADD COLUMN IF NOT EXISTS "pickup_signature_media_id" bigint;
ALTER TABLE "sek_order" ADD COLUMN IF NOT EXISTS "delivery_signature_media_id" bigint;
