-- Call history entries are delivered as chat messages (direct calls).
ALTER TABLE "sek_message" DROP CONSTRAINT IF EXISTS "sek_message_type_check";
ALTER TABLE "sek_message" ADD CONSTRAINT "sek_message_type_check" CHECK (
    "type" IN ('text','image','file','audio','location','system',
        'broadcast_order','poll','order','order_action','call')
);
ALTER TABLE "sek_call" ADD COLUMN IF NOT EXISTS "message_id" bigint;
