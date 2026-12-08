-- Vehicle requested for a broadcast ride (motor/mobil/kurir).
ALTER TABLE "sek_broadcast_job"
    ADD COLUMN IF NOT EXISTS "vehicle" varchar(16) NOT NULL DEFAULT 'motor';
