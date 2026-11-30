-- Upgrade for existing installs: adds the Visitor role (register / login / upload photos).
-- Fresh installs do NOT need this file - visitor_photo_slideshow.sql already includes it.
USE `visitor_photo_slideshow`;

ALTER TABLE `login_attempts` ADD COLUMN `scope` ENUM('admin','user') NOT NULL DEFAULT 'admin' AFTER `username`;

CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`     VARCHAR(100) NOT NULL,
  `email`         VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `avatar`        VARCHAR(255) NULL,
  `role`          ENUM('visitor') NOT NULL DEFAULT 'visitor',
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `last_login_at` DATETIME     NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `visitor_photos` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `title`       VARCHAR(150) NULL,
  `caption`     VARCHAR(300) NULL,
  `image`       VARCHAR(255) NOT NULL,
  `status`      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_at` DATETIME NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vp_status` (`status`,`created_at`),
  KEY `idx_vp_user` (`user_id`),
  CONSTRAINT `fk_vp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `site_settings` (`setting_key`,`setting_value`) VALUES
('allow_registration','1'),('visitor_auto_approve','0'),('visitor_max_photos','10');

UPDATE `sections` SET `sort_order` = 5 WHERE `section_key` = 'contact';
INSERT IGNORE INTO `sections` (`section_key`,`title`,`subtitle`,`content`,`is_visible`,`sort_order`) VALUES
('visitor_photos','Visitor Photos','Moments shared by our visitors','Register for free and share your own photo with everyone who visits.',1,4);
