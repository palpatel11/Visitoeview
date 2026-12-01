-- Upgrade: live "Visitor Photo Slideshow" (guest name + photos -> display screen).
-- Fresh installs do NOT need this file - visitor_photo_slideshow.sql already includes it.
USE `visitor_photo_slideshow`;

ALTER TABLE `login_attempts` MODIFY `scope` ENUM('admin','user','guest') NOT NULL DEFAULT 'admin';

-- A guest = anybody who shares photos. No password. Each browser/device is recognised by a random
-- cookie token (only its SHA-256 hash is stored, table guest_devices); a personal recovery code
-- (id + secret, bcrypt-hashed) lets the same guest be recognised on a NEW device.
CREATE TABLE IF NOT EXISTS `guests` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `display_name`    VARCHAR(60)  NOT NULL,
  `code_hash`       VARCHAR(255) NULL,
  `consent_version` CHAR(64)     NOT NULL,
  `consent_at`      DATETIME     NOT NULL,
  `visit_count`     INT UNSIGNED NOT NULL DEFAULT 1,
  `first_seen_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_seen_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `guest_devices` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guest_id`     INT UNSIGNED NOT NULL,
  `token_hash`   CHAR(64)     NOT NULL,
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `last_seen_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gd_token` (`token_hash`),
  KEY `idx_gd_guest` (`guest_id`),
  CONSTRAINT `fk_gd_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `guest_photos` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guest_id`   INT UNSIGNED NOT NULL,
  `image`      VARCHAR(255) NOT NULL,
  `size_bytes` INT UNSIGNED  NOT NULL DEFAULT 0,
  `width`      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `height`     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `sha256`     CHAR(64)     NOT NULL,
  `status`     ENUM('live','removed') NOT NULL DEFAULT 'live',
  `ip_address` VARCHAR(45)  NULL,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gp_guest_hash` (`guest_id`,`sha256`),
  KEY `idx_gp_status_created` (`status`,`created_at`),
  KEY `idx_gp_ip_created` (`ip_address`,`created_at`),
  CONSTRAINT `fk_gp_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per completed upload ("play this now"). The display screen polls for rows newer than the last one it saw.
CREATE TABLE IF NOT EXISTS `spotlights` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guest_id`          INT UNSIGNED NOT NULL,
  `returning_visitor` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sp_created` (`created_at`),
  CONSTRAINT `fk_sp_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `spotlight_photos` (
  `spotlight_id` BIGINT UNSIGNED NOT NULL,
  `photo_id`     INT UNSIGNED NOT NULL,
  `position`     SMALLINT UNSIGNED NOT NULL,
  `is_previous`  TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`spotlight_id`,`photo_id`),
  KEY `idx_spp_photo` (`photo_id`),
  CONSTRAINT `fk_spp_spot` FOREIGN KEY (`spotlight_id`) REFERENCES `spotlights` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_spp_photo` FOREIGN KEY (`photo_id`) REFERENCES `guest_photos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `site_settings` (`setting_key`,`setting_value`) VALUES
('display_seconds','8'),
('display_previous_max','5'),
('guest_retention_days','30'),
('display_title','Share your photo!'),
('consent_text','I confirm that I am the person in these photos, or that everyone shown has agreed, and I agree that my name and photos will be shown publicly on the event display screen. I can delete my photos at any time from this page, and they are deleted automatically after the retention period. They are not used for anything else.');
