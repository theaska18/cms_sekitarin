ALTER TABLE `sek_payment`
    ADD COLUMN `market_order_id` bigint DEFAULT NULL,
    ADD KEY `idx_sek_payment_market_order` (`market_order_id`);
ALTER TABLE `sek_order`
    ADD COLUMN `paid_at` datetime DEFAULT NULL;
