-- AI-assisted initial price for chat orders.
ALTER TABLE `sek_ai_config`
    ADD COLUMN `price_enabled` tinyint(1) NOT NULL DEFAULT 0 AFTER `verify_enabled`;
