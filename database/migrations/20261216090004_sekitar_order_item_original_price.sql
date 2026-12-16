ALTER TABLE `sek_order_item`
    ADD COLUMN `original_price` decimal(14,2) DEFAULT NULL;
UPDATE `sek_order_item` oi
JOIN `sek_service` s ON s.`service_id` = oi.`service_id`
SET oi.`original_price` = s.`price`
WHERE oi.`original_price` IS NULL AND oi.`price` < s.`price`;
