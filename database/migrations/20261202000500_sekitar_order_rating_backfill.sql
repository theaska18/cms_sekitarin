-- Backfill account reviews from chat-order ratings that were stored before the
-- rate endpoint started writing sek_review.
INSERT INTO `sek_review` (`account_id`, `user_id`, `rating`, `body`, `created_at`, `updated_at`)
SELECT o.`driver_account_id`, o.`requester_user_id`, o.`rating`, o.`rating_body`,
       COALESCE(o.`rated_at`, o.`updated_at`), COALESCE(o.`rated_at`, o.`updated_at`)
FROM `sek_chat_order` o
LEFT JOIN `sek_review` r
    ON r.`account_id` = o.`driver_account_id` AND r.`user_id` = o.`requester_user_id`
WHERE o.`rating` IS NOT NULL AND r.`review_id` IS NULL;
