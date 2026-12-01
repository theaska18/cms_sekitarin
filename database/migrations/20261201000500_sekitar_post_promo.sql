-- Promo label for business posts.
ALTER TABLE `sek_post`
    ADD COLUMN `is_promo` tinyint(1) NOT NULL DEFAULT 0 AFTER `caption`,
    ADD COLUMN `promo_text` varchar(80) DEFAULT NULL AFTER `is_promo`;
