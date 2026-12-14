ALTER TABLE "sek_conversation"
  ADD COLUMN IF NOT EXISTS "disappear_seconds" integer NULL;
