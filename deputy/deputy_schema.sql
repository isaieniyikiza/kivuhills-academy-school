CREATE TABLE IF NOT EXISTS `deputies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_deputy_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `deputies`
  ADD COLUMN IF NOT EXISTS `category_id` int(10) unsigned DEFAULT NULL AFTER `password`,
  ADD COLUMN IF NOT EXISTS `profile_image` varchar(255) DEFAULT NULL AFTER `category_id`;
