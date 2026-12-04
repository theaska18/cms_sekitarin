ALTER TABLE "sek_account"
    ADD COLUMN IF NOT EXISTS "vehicle_plate" varchar(20);
