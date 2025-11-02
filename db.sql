-- SQL схема для MySQL
CREATE DATABASE IF NOT EXISTS `beauty_bookings` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `beauty_bookings`;

CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `service` VARCHAR(255) NOT NULL,
  `name` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(64) NOT NULL,
  `email` VARCHAR(255) DEFAULT NULL,
  `tg` VARCHAR(255) DEFAULT NULL,
  `datetime` DATETIME NOT NULL,
  `notes` TEXT,
  `status` ENUM('new','confirmed','done','cancelled') DEFAULT 'new',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX (`datetime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
