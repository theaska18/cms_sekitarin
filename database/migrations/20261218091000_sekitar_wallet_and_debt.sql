CREATE TABLE IF NOT EXISTS `sek_wallet` (
  `user_id` bigint NOT NULL,
  `currency_code` char(3) NOT NULL DEFAULT 'IDR',
  `balance` decimal(18,2) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`, `currency_code`)
);
CREATE TABLE IF NOT EXISTS `sek_wallet_entry` (
  `entry_id` bigint NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` bigint NOT NULL,
  `account_id` bigint DEFAULT NULL,
  `currency_code` char(3) NOT NULL DEFAULT 'IDR',
  `delta` decimal(18,2) NOT NULL DEFAULT 0,
  `kind` varchar(32) NOT NULL,
  `ref_type` varchar(32) DEFAULT NULL,
  `ref_id` bigint DEFAULT NULL,
  `memo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS `sek_debt_limit` (
  `currency_code` char(3) NOT NULL PRIMARY KEY,
  `max_debt` decimal(18,2) NOT NULL DEFAULT 0,
  `active` tinyint NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT IGNORE INTO `sek_debt_limit` (`currency_code`, `max_debt`, `active`) VALUES ('IDR', 100000, 1), ('USD', 10, 1);
ALTER TABLE `sek_payment` ADD COLUMN `wallet_user_id` bigint DEFAULT NULL, ADD COLUMN `wallet_currency` char(3) DEFAULT NULL;
