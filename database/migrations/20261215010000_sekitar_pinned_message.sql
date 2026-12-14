ALTER TABLE "sek_conversation"
  ADD COLUMN IF NOT EXISTS "pinned_message_id" bigint NULL;

ALTER TABLE "sek_conversation"
  DROP CONSTRAINT IF EXISTS "fk_sek_conversation_pinned_message";

ALTER TABLE "sek_conversation"
  ADD CONSTRAINT "fk_sek_conversation_pinned_message"
  FOREIGN KEY ("pinned_message_id") REFERENCES "sek_message"("message_id")
  ON UPDATE CASCADE ON DELETE SET NULL;
