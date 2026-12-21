ALTER TABLE `sek_chat_order` ADD COLUMN `code` VARCHAR(40) NULL AFTER `order_id`;
UPDATE `sek_chat_order`
SET `code` = CONCAT('ORD-', DATE_FORMAT(`created_at`, '%y%m%d'), '-',
    UPPER(SUBSTRING(MD5(CONCAT('chat-order-', `order_id`)), 1, 6)))
WHERE `code` IS NULL OR `code` = '';
CREATE UNIQUE INDEX `sek_chat_order_code_key` ON `sek_chat_order` (`code`);
