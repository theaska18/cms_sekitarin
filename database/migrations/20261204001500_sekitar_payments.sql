CREATE TABLE IF NOT EXISTS `sek_payment` (
    `payment_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `order_id` bigint unsigned DEFAULT NULL,
    `provider` varchar(16) NOT NULL DEFAULT 'duitku',
    `merchant_order_id` varchar(50) NOT NULL,
    `channel` varchar(8) DEFAULT NULL,
    `amount` bigint NOT NULL DEFAULT 0,
    `fee` bigint NOT NULL DEFAULT 0,
    `status` varchar(16) NOT NULL DEFAULT 'pending',
    `provider_reference` varchar(64) DEFAULT NULL,
    `payment_url` varchar(255) DEFAULT NULL,
    `va_number` varchar(64) DEFAULT NULL,
    `qr_string` text,
    `expires_at` datetime DEFAULT NULL,
    `paid_at` datetime DEFAULT NULL,
    `created_at` datetime NOT NULL,
    `updated_at` datetime NOT NULL,
    PRIMARY KEY (`payment_id`),
    UNIQUE KEY `uk_sek_payment_merchant_order` (`merchant_order_id`),
    KEY `idx_sek_payment_order` (`order_id`),
    KEY `idx_sek_payment_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sek_payment_event` (
    `event_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `payment_id` bigint unsigned DEFAULT NULL,
    `merchant_order_id` varchar(50) DEFAULT NULL,
    `result_code` varchar(8) DEFAULT NULL,
    `amount` bigint DEFAULT NULL,
    `signature_ok` tinyint(1) NOT NULL DEFAULT 0,
    `source_ip` varchar(64) DEFAULT NULL,
    `payload_json` text,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`event_id`),
    KEY `idx_sek_payment_event_order` (`merchant_order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sek_invoice` (
    `invoice_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `invoice_no` varchar(40) NOT NULL,
    `order_id` bigint unsigned DEFAULT NULL,
    `amount` bigint NOT NULL DEFAULT 0,
    `currency` char(3) NOT NULL DEFAULT 'IDR',
    `issued_at` datetime NOT NULL,
    PRIMARY KEY (`invoice_id`),
    UNIQUE KEY `uk_sek_invoice_no` (`invoice_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `sek_ledger_account` (
    `account_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `code` varchar(32) NOT NULL,
    `name` varchar(80) NOT NULL,
    `type` varchar(12) NOT NULL,
    PRIMARY KEY (`account_id`),
    UNIQUE KEY `uk_sek_ledger_account_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `sek_ledger_account` (`code`,`name`,`type`) VALUES
    ('escrow','Escrow pembayaran','asset'),
    ('bank','Bank / penyedia pembayaran','asset'),
    ('platform_revenue','Pendapatan platform','revenue'),
    ('payment_fee','Biaya pembayaran','expense'),
    ('seller_payable','Hutang ke penjual/driver','liability'),
    ('refund_payable','Refund','liability'),
    ('tax_payable','Pajak','liability');

CREATE TABLE IF NOT EXISTS `sek_ledger_entry` (
    `entry_id` bigint unsigned NOT NULL AUTO_INCREMENT,
    `account_code` varchar(32) NOT NULL,
    `debit` bigint NOT NULL DEFAULT 0,
    `credit` bigint NOT NULL DEFAULT 0,
    `ref_type` varchar(16) NOT NULL,
    `ref_id` bigint unsigned DEFAULT NULL,
    `memo` varchar(255) DEFAULT NULL,
    `created_at` datetime NOT NULL,
    PRIMARY KEY (`entry_id`),
    KEY `idx_sek_ledger_ref` (`ref_type`,`ref_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `sek_chat_order`
    ADD COLUMN `payment_status` varchar(16) NOT NULL DEFAULT 'unpaid',
    ADD COLUMN `paid_at` datetime DEFAULT NULL;
