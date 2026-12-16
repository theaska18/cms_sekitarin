ALTER TABLE `sek_order`
    ADD COLUMN `rating` tinyint DEFAULT NULL,
    ADD COLUMN `rating_body` varchar(500) DEFAULT NULL,
    ADD COLUMN `rated_at` datetime DEFAULT NULL;
