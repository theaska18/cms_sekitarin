CREATE TABLE IF NOT EXISTS "sek_message_pin" (
  "conversation_id" bigint NOT NULL,
  "message_id" bigint NOT NULL,
  "pinned_by_user_id" bigint NOT NULL,
  "created_at" timestamp(0) without time zone NOT NULL DEFAULT (now() AT TIME ZONE 'utc'),
  CONSTRAINT "sek_message_pin_pkey" PRIMARY KEY ("conversation_id", "message_id"),
  CONSTRAINT "sek_message_pin_fk_conversation" FOREIGN KEY ("conversation_id")
    REFERENCES "sek_conversation"("conversation_id") ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT "sek_message_pin_fk_message" FOREIGN KEY ("message_id")
    REFERENCES "sek_message"("message_id") ON UPDATE CASCADE ON DELETE CASCADE
);

INSERT INTO "sek_message_pin" ("conversation_id", "message_id", "pinned_by_user_id", "created_at")
SELECT "conversation_id", "pinned_message_id", "created_by_user_id",
       COALESCE("updated_at", "created_at", now() AT TIME ZONE 'utc')
FROM "sek_conversation"
WHERE "pinned_message_id" IS NOT NULL
ON CONFLICT DO NOTHING;
