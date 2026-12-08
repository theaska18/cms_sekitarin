-- Allow the broadcast_order card message type (varchar was 8 and the CHECK
-- constraint only listed the original message types).
ALTER TABLE "sek_message"
    ALTER COLUMN "type" TYPE varchar(32);

ALTER TABLE "sek_message" DROP CONSTRAINT IF EXISTS "sek_message_type_check";
ALTER TABLE "sek_message" ADD CONSTRAINT "sek_message_type_check"
    CHECK ("type" IN ('text', 'image', 'file', 'audio', 'location', 'system', 'broadcast_order'));
