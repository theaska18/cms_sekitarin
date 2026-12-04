CREATE TABLE IF NOT EXISTS `sek_job_queue` (
    `job_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `kind` varchar(32) NOT NULL,
    `ref_id` bigint unsigned NOT NULL,
    `status` varchar(16) NOT NULL DEFAULT 'pending',
    `attempts` int NOT NULL DEFAULT 0,
    `available_at` datetime NOT NULL,
    `locked_at` datetime DEFAULT NULL,
    `locked_by` varchar(64) DEFAULT NULL,
    `last_error` varchar(255) DEFAULT NULL,
    `payload_json` text,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`job_id`),
    KEY `idx_sek_job_queue_claim` (`status`, `available_at`),
    KEY `idx_sek_job_queue_ref` (`kind`, `ref_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `sek_area_report`
    ADD COLUMN `ai_status` varchar(16) DEFAULT NULL,
    ADD COLUMN `ai_action` varchar(16) DEFAULT NULL,
    ADD COLUMN `ai_confidence` decimal(4,3) DEFAULT NULL,
    ADD COLUMN `ai_reason` varchar(255) DEFAULT NULL,
    ADD COLUMN `ai_new_name` varchar(120) DEFAULT NULL,
    ADD COLUMN `ai_processed_at` datetime DEFAULT NULL;
