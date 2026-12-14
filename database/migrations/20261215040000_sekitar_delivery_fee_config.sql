ALTER TABLE `sek_ai_config`
    ADD COLUMN `delivery_base_fee` decimal(18,2) NOT NULL DEFAULT 5000.00,
    ADD COLUMN `delivery_per_km` decimal(18,2) NOT NULL DEFAULT 2500.00,
    ADD COLUMN `delivery_step_km` decimal(8,2) NOT NULL DEFAULT 0.50,
    ADD COLUMN `delivery_min_fee` decimal(18,2) NOT NULL DEFAULT 5000.00,
    ADD COLUMN `delivery_max_fee` decimal(18,2) NOT NULL DEFAULT 50000.00,
    ADD COLUMN `delivery_round_to` decimal(18,2) NOT NULL DEFAULT 500.00,
    ADD COLUMN `delivery_rush_multiplier` decimal(6,2) NOT NULL DEFAULT 1.00;

ALTER TABLE `sek_area`
    ADD COLUMN `delivery_fee` decimal(18,2) DEFAULT NULL;
