ALTER TABLE `sek_account`
    ADD COLUMN `internal_delivery_base` decimal(14,2) NOT NULL DEFAULT 0,
    ADD COLUMN `internal_delivery_per_km` decimal(14,2) NOT NULL DEFAULT 0;
