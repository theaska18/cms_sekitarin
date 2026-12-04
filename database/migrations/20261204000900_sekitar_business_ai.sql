ALTER TABLE `sek_account`
    ADD COLUMN `business_ai_status` varchar(16) DEFAULT NULL AFTER `business_verify_note`,
    ADD COLUMN `business_ai_score` decimal(4,3) DEFAULT NULL AFTER `business_ai_status`,
    ADD COLUMN `business_ai_reason` varchar(255) DEFAULT NULL AFTER `business_ai_score`,
    ADD COLUMN `business_ai_checked_at` datetime DEFAULT NULL AFTER `business_ai_reason`;
