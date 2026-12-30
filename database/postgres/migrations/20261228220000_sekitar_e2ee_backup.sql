-- Encrypted E2EE conversation key envelopes for recovery / multi-device.
CREATE TABLE IF NOT EXISTS "sek_e2ee_backup" (
  "conversation_id" bigint NOT NULL,
  "user_id" bigint NOT NULL,
  "envelope" varchar(4000) NOT NULL,
  "updated_at" timestamp(0) NOT NULL,
  PRIMARY KEY ("conversation_id", "user_id")
);
