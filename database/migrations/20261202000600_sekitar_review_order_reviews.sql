-- One review row per rated chat order (previously all ratings by the same user
-- on the same business account collapsed into a single row).
ALTER TABLE `sek_review`
    ADD COLUMN `order_id` bigint unsigned DEFAULT NULL AFTER `user_id`,
    ADD KEY `idx_sek_review_order` (`order_id`);

ALTER TABLE `sek_review` DROP INDEX `uk_sek_review_user`;
ALTER TABLE `sek_review`
    ADD UNIQUE KEY `uk_sek_review_order` (`account_id`, `user_id`, `order_id`);

-- Point earlier order ratings at the newest rated order of that pair so they
-- are no longer treated as standalone account reviews.
UPDATE `sek_review` r
JOIN (
    SELECT `driver_account_id`, `requester_user_id`, MAX(`order_id`) AS `order_id`
    FROM `sek_chat_order`
    WHERE `rating` IS NOT NULL
    GROUP BY `driver_account_id`, `requester_user_id`
) o ON o.`driver_account_id` = r.`account_id` AND o.`requester_user_id` = r.`user_id`
SET r.`order_id` = o.`order_id`
WHERE r.`order_id` IS NULL;

-- Create the missing per-order review rows.
INSERT INTO `sek_review`
    (`account_id`, `user_id`, `order_id`, `rating`, `body`, `created_at`, `updated_at`)
SELECT o.`driver_account_id`, o.`requester_user_id`, o.`order_id`, o.`rating`,
       o.`rating_body`, COALESCE(o.`rated_at`, o.`updated_at`),
       COALESCE(o.`rated_at`, o.`updated_at`)
FROM `sek_chat_order` o
LEFT JOIN `sek_review` r
    ON r.`account_id` = o.`driver_account_id`
   AND r.`user_id` = o.`requester_user_id`
   AND r.`order_id` = o.`order_id`
WHERE o.`rating` IS NOT NULL AND r.`review_id` IS NULL;
