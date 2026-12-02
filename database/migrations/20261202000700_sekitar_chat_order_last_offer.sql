-- Track which side made the latest price offer so the other side knows when it
-- is its turn to counter.
ALTER TABLE `sek_chat_order`
    ADD COLUMN `last_offer_by` enum('requester','driver') DEFAULT NULL
    AFTER `price_locked`;

UPDATE `sek_chat_order`
SET `last_offer_by` = CASE
    WHEN `requester_price` IS NOT NULL AND `driver_price` IS NULL THEN 'requester'
    WHEN `driver_price` IS NOT NULL THEN 'driver'
    ELSE NULL
END
WHERE `last_offer_by` IS NULL;
