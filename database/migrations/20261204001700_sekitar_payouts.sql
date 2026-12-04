CREATE TABLE IF NOT EXISTS `sek_fee_rule` (
    `rule_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `scope` varchar(16) NOT NULL DEFAULT 'order',
    `percent` decimal(5,2) NOT NULL DEFAULT 10.00,
    `fixed` bigint NOT NULL DEFAULT 0,
    `min_fee` bigint NOT NULL DEFAULT 0,
    `max_fee` bigint NOT NULL DEFAULT 0,
    `active` tinyint(1) NOT NULL DEFAULT 1,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`rule_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO `sek_fee_rule` (`scope`,`percent`,`fixed`,`min_fee`,`max_fee`,`active`,`created_at`,`updated_at`)
SELECT 'order',10.00,0,0,0,1,NOW(),NOW() FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `sek_fee_rule` WHERE `scope`='order');

CREATE TABLE IF NOT EXISTS `sek_payout_account` (
    `payout_account_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL,
    `bank_code` varchar(16) NOT NULL,
    `bank_name` varchar(80) NOT NULL,
    `account_number` varchar(40) NOT NULL,
    `account_name` varchar(120) NOT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`payout_account_id`),
    UNIQUE KEY `uk_sek_payout_account_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sek_payout` (
    `payout_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `user_id` bigint unsigned NOT NULL,
    `account_id` bigint unsigned NOT NULL,
    `amount` bigint NOT NULL DEFAULT 0,
    `fee` bigint NOT NULL DEFAULT 0,
    `status` varchar(16) NOT NULL DEFAULT 'pending',
    `bank_code` varchar(16) DEFAULT NULL,
    `bank_name` varchar(80) DEFAULT NULL,
    `account_number` varchar(40) DEFAULT NULL,
    `account_name` varchar(120) DEFAULT NULL,
    `provider_reference` varchar(64) DEFAULT NULL,
    `requested_at` datetime NOT NULL,
    `processed_at` datetime DEFAULT NULL,
    `notes` varchar(255) DEFAULT NULL,
    PRIMARY KEY (`payout_id`),
    KEY `idx_sek_payout_account` (`account_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sek_payout_item` (
    `item_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `payout_id` bigint unsigned NOT NULL,
    `order_id` bigint unsigned NOT NULL,
    `amount` bigint NOT NULL DEFAULT 0,
    PRIMARY KEY (`item_id`),
    UNIQUE KEY `uk_sek_payout_item_order` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `sek_chat_order`
    ADD COLUMN `platform_fee` bigint NOT NULL DEFAULT 0,
    ADD COLUMN `payout_status` varchar(16) NOT NULL DEFAULT 'pending',
    ADD COLUMN `settled_at` datetime DEFAULT NULL;

INSERT IGNORE INTO `sek_ledger_account` (`code`,`name`,`type`) VALUES
    ('payout_clearing','Pencairan sedang diproses','liability');
