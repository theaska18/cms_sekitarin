CREATE TABLE IF NOT EXISTS `sek_link_preview` (
  `url_hash` char(64) NOT NULL,
  `url` varchar(2048) NOT NULL,
  `status` varchar(8) NOT NULL DEFAULT 'ok',
  `title` varchar(300) DEFAULT NULL,
  `description` varchar(1000) DEFAULT NULL,
  `image_url` varchar(2048) DEFAULT NULL,
  `site_name` varchar(200) DEFAULT NULL,
  `fetched_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  PRIMARY KEY (`url_hash`),
  KEY `idx_sek_link_preview_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
