-- Business owners can reply once to a review.
ALTER TABLE `sek_review`
    ADD COLUMN `reply_body` varchar(500) DEFAULT NULL AFTER `body`,
    ADD COLUMN `replied_at` datetime DEFAULT NULL AFTER `reply_body`,
    ADD COLUMN `replied_by` bigint unsigned DEFAULT NULL AFTER `replied_at`;
