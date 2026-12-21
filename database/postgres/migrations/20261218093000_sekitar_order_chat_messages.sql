-- Driver chat orders are delivered as chat messages (order + order_action).
ALTER TABLE "sek_message" DROP CONSTRAINT IF EXISTS "sek_message_type_check";
ALTER TABLE "sek_message" ADD CONSTRAINT "sek_message_type_check" CHECK (
    "type"::text = ANY (ARRAY[
        'text','image','file','audio','location','system',
        'broadcast_order','poll','order','order_action'
    ]::text[])
);
