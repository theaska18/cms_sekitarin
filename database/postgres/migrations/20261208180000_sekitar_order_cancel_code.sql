-- Reason code for cancelled marketplace orders so the app can localise the
-- explanation instead of showing a raw Indonesian sentence.
ALTER TABLE "sek_order"
    ADD COLUMN IF NOT EXISTS "cancel_code" varchar(32);
