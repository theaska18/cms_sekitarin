ALTER TABLE `sek_account`
    ADD COLUMN `vehicle_plate` varchar(20) DEFAULT NULL AFTER `unit_label`;
