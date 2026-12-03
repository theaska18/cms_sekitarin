ALTER TABLE `sek_chat_order`
    ADD COLUMN `cancelled_by` enum('driver','requester','system') DEFAULT NULL
    AFTER `cancel_reason`;

UPDATE `sek_chat_order`
SET `cancelled_by` = 'system'
WHERE `status` = 'dibatalkan'
  AND `cancelled_by` IS NULL
  AND `cancel_reason` = 'Tidak menjawab';
