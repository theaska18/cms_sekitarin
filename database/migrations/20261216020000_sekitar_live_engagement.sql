ALTER TABLE `sek_live`
    ADD COLUMN `peak_viewer_count` int NOT NULL DEFAULT 0,
    ADD COLUMN `like_count` int NOT NULL DEFAULT 0;
CREATE INDEX `sek_order_live_idx` ON `sek_order` (`live_id`);
