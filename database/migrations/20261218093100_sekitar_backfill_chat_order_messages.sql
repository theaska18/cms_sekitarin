INSERT INTO `sek_message` (`conversation_id`, `sender_user_id`, `sender_account_id`, `type`, `body`, `created_at`)
SELECT o.`conversation_id`, o.`requester_user_id`, o.`requester_account_id`, 'order',
       JSON_OBJECT('kind','chat_order','order_id',o.`order_id`,
                   'amount', COALESCE(o.`driver_price`, o.`requester_price`, 0),
                   'currency', o.`currency_code`, 'status', o.`status`),
       o.`created_at`
FROM `sek_chat_order` o
WHERE o.`conversation_id` IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM `sek_message` m
      WHERE m.`conversation_id` = o.`conversation_id`
        AND m.`type` = 'order'
        AND JSON_UNQUOTE(JSON_EXTRACT(m.`body`, '$.order_id')) = o.`order_id`
  );
