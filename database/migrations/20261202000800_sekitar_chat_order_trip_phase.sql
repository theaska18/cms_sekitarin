-- Trip phase shown to the requester: being picked up or being delivered.
ALTER TABLE `sek_chat_order`
    ADD COLUMN `trip_phase` enum('pickup','delivering') DEFAULT NULL
    AFTER `status`;

UPDATE `sek_chat_order`
SET `trip_phase` = 'pickup'
WHERE `status` = 'disetujui' AND `trip_phase` IS NULL;
