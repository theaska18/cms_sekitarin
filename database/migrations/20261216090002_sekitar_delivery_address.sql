CREATE TABLE IF NOT EXISTS `sek_delivery_address` (
  `address_id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint NOT NULL,
  `label` varchar(120) DEFAULT NULL,
  `address` varchar(255) NOT NULL,
  `lat` decimal(10,7) NOT NULL,
  `lng` decimal(10,7) NOT NULL,
  `used_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`address_id`),
  KEY `idx_sek_delivery_address_user` (`user_id`, `used_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
