-- Requester rating after an order is completed.
ALTER TABLE `sek_chat_order`
    ADD COLUMN `rating` tinyint unsigned DEFAULT NULL AFTER `finished_at`,
    ADD COLUMN `rating_body` varchar(500) DEFAULT NULL AFTER `rating`,
    ADD COLUMN `rated_at` datetime DEFAULT NULL AFTER `rating_body`;
