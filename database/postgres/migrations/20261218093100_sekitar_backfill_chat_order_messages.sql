-- Give existing driver chat orders their order chat message (one per order).
INSERT INTO "sek_message" ("conversation_id", "sender_user_id", "sender_account_id", "type", "body", "created_at")
SELECT o."conversation_id", o."requester_user_id", o."requester_account_id", 'order',
       json_build_object(
           'kind', 'chat_order',
           'order_id', o."order_id",
           'amount', COALESCE(o."driver_price", o."requester_price", 0),
           'currency', o."currency_code",
           'status', o."status"
       )::text,
       o."created_at"
FROM "sek_chat_order" o
WHERE o."conversation_id" IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM "sek_message" m
      WHERE m."conversation_id" = o."conversation_id"
        AND m."type" = 'order'
        AND (m."body"::jsonb ->> 'order_id')::bigint = o."order_id"
  );
