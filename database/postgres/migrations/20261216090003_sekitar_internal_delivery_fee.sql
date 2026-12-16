-- Per-account internal (self-delivery) fee: base fee + per-km rate.
ALTER TABLE "sek_account"
    ADD COLUMN IF NOT EXISTS "internal_delivery_base" numeric(14,2) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS "internal_delivery_per_km" numeric(14,2) NOT NULL DEFAULT 0;
