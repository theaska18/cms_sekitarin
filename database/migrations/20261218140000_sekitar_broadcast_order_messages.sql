ALTER TABLE `sek_broadcast_job` ADD COLUMN `code` VARCHAR(40) NULL AFTER `job_id`;
ALTER TABLE `sek_broadcast_job` ADD COLUMN `conversation_id` BIGINT NULL AFTER `code`;
UPDATE `sek_broadcast_job`
SET `code` = CONCAT('ORD-', DATE_FORMAT(`created_at`, '%y%m%d'), '-',
    UPPER(SUBSTRING(MD5(CONCAT('broadcast-job-', `job_id`)), 1, 6)))
WHERE `code` IS NULL OR `code` = '';
CREATE UNIQUE INDEX `sek_broadcast_job_code_key` ON `sek_broadcast_job` (`code`);
