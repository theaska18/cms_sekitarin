-- Negotiation deadline: orders must be accepted within 5 minutes.
ALTER TABLE `sek_chat_order`
    ADD COLUMN `expires_at` datetime DEFAULT NULL AFTER `currency_code`;

UPDATE `sek_chat_order`
SET `expires_at` = DATE_ADD(`created_at`, INTERVAL 5 MINUTE)
WHERE `expires_at` IS NULL;
