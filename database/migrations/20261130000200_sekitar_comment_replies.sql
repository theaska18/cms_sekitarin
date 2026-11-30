-- Comment replies and aggregated notification keys.
ALTER TABLE `sek_post_comment`
    ADD COLUMN `parent_comment_id` bigint unsigned DEFAULT NULL AFTER `account_id`,
    ADD KEY `idx_sek_post_comment_parent` (`parent_comment_id`);

ALTER TABLE `sek_notification`
    ADD COLUMN `aggregate_key` varchar(120) DEFAULT NULL AFTER `type`,
    ADD KEY `idx_sek_notification_aggregate` (`user_id`, `type`, `aggregate_key`, `read_at`);
