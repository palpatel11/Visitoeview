-- ============================================================
-- Visitor Photo Slideshow - MySQL / MariaDB schema + seed data
-- Import:  mysql -u root -p < visitor_photo_slideshow.sql
--      or  phpMyAdmin > Import
-- Includes the Visitor role (users + visitor_photos tables).
-- Default admin login: admin / admin  (forced change at first login)
-- ============================================================
CREATE DATABASE IF NOT EXISTS `visitor_photo_slideshow`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `visitor_photo_slideshow`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `spotlight_photos`, `spotlights`, `guest_photos`, `guest_devices`, `guests`, `visitor_photos`, `users`, `login_attempts`, `visitors`, `contact_messages`, `gallery_images`,
  `gallery_categories`, `slides`, `sections`, `hero_profile`, `site_settings`, `admins`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `admins` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`             VARCHAR(50)  NOT NULL,
  `password_hash`        VARCHAR(255) NOT NULL,
  `must_change_password` TINYINT(1)   NOT NULL DEFAULT 1,
  `last_login_at`        DATETIME     NULL,
  `created_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `site_settings` (
  `setting_key`   VARCHAR(60)  NOT NULL,
  `setting_value` TEXT         NULL,
  `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `hero_profile` (
  `id`          TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `person_name` VARCHAR(120) NOT NULL,
  `designation` VARCHAR(150) NULL,
  `tagline`     VARCHAR(255) NULL,
  `short_bio`   TEXT         NULL,
  `photo`       VARCHAR(255) NULL,
  `button_text` VARCHAR(60)  NULL,
  `button_link` VARCHAR(255) NULL,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `sections` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `section_key` VARCHAR(30)  NOT NULL,
  `title`       VARCHAR(150) NOT NULL,
  `subtitle`    VARCHAR(255) NULL,
  `content`     TEXT         NULL,
  `image`       VARCHAR(255) NULL,
  `is_visible`  TINYINT(1)   NOT NULL DEFAULT 1,
  `sort_order`  SMALLINT     NOT NULL DEFAULT 0,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sections_key` (`section_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `slides` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`      VARCHAR(150) NULL,
  `caption`    VARCHAR(300) NULL,
  `image`      VARCHAR(255) NOT NULL,
  `sort_order` SMALLINT     NOT NULL DEFAULT 0,
  `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_slides_active_sort` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `gallery_categories` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(80)  NOT NULL,
  `sort_order` SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_gcat_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `gallery_images` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NULL,
  `title`       VARCHAR(150) NULL,
  `image`       VARCHAR(255) NOT NULL,
  `sort_order`  SMALLINT     NOT NULL DEFAULT 0,
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gimg_cat` (`category_id`),
  KEY `idx_gimg_active_sort` (`is_active`,`sort_order`),
  CONSTRAINT `fk_gimg_cat` FOREIGN KEY (`category_id`)
    REFERENCES `gallery_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `contact_messages` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(100) NOT NULL,
  `email`      VARCHAR(150) NOT NULL,
  `subject`    VARCHAR(150) NULL,
  `message`    TEXT         NOT NULL,
  `ip_address` VARCHAR(45)  NULL,
  `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_msg_read` (`is_read`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `visitors` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45)  NULL,
  `user_agent` VARCHAR(255) NULL,
  `visited_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_visitors_date` (`visited_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `login_attempts` (
  `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address`   VARCHAR(45) NOT NULL,
  `username`     VARCHAR(50) NULL,
  `scope`        ENUM('admin','user','guest') NOT NULL DEFAULT 'admin',
  `attempted_at` TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_ip` (`ip_address`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `users` (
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

CREATE TABLE `visitor_photos` (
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


-- A guest = anybody who shares photos. No password. Each browser/device is recognised by a random
-- cookie token (only its SHA-256 hash is stored, table guest_devices); a personal recovery code
-- (id + secret, bcrypt-hashed) lets the same guest be recognised on a NEW device.
CREATE TABLE `guests` (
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

CREATE TABLE `guest_devices` (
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

CREATE TABLE `guest_photos` (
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
CREATE TABLE `spotlights` (
  `id`                BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `guest_id`          INT UNSIGNED NOT NULL,
  `returning_visitor` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sp_created` (`created_at`),
  CONSTRAINT `fk_sp_guest` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `spotlight_photos` (
  `spotlight_id` BIGINT UNSIGNED NOT NULL,
  `photo_id`     INT UNSIGNED NOT NULL,
  `position`     SMALLINT UNSIGNED NOT NULL,
  `is_previous`  TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`spotlight_id`,`photo_id`),
  KEY `idx_spp_photo` (`photo_id`),
  CONSTRAINT `fk_spp_spot` FOREIGN KEY (`spotlight_id`) REFERENCES `spotlights` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_spp_photo` FOREIGN KEY (`photo_id`) REFERENCES `guest_photos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ---------------------------- SEED DATA ----------------------------
-- password for "admin" is: admin  (bcrypt) ; must_change_password = 1
INSERT INTO `admins` (`username`,`password_hash`,`must_change_password`) VALUES
('admin','$2y$10$ImaAXxwxV4YgllW.e/A9devi3ZKA24.2U2nVFTBduQcE1zvh./p7S',1);

INSERT INTO `site_settings` (`setting_key`,`setting_value`) VALUES
('site_title','Visitor Photo Slideshow'),
('meta_description','A professional personal photo slideshow and gallery website.'),
('primary_color','#2563eb'),
('slide_interval','5000'),
('contact_email','hello@example.com'),
('contact_phone','+91 00000 00000'),
('contact_address','Mumbai, Maharashtra, India'),
('facebook_url',''),
('instagram_url',''),
('twitter_url',''),
('linkedin_url',''),
('footer_text','All rights reserved.'),
('allow_registration','1'),
('visitor_auto_approve','0'),
('visitor_max_photos','10'),
('display_seconds','8'),
('display_previous_max','5'),
('guest_retention_days','30'),
('display_title','Share your photo!'),
('consent_text','I confirm that I am the person in these photos, or that everyone shown has agreed, and I agree that my name and photos will be shown publicly on the event display screen. I can delete my photos at any time from this page, and they are deleted automatically after the retention period. They are not used for anything else.');

INSERT INTO `hero_profile` (`id`,`person_name`,`designation`,`tagline`,`short_bio`,`photo`,`button_text`,`button_link`) VALUES
(1,'Your Name','Photographer & Storyteller','Capturing moments that last a lifetime.',
 'Welcome to my photo story. Browse the slideshow and gallery below to explore my favourite moments.',
 NULL,'View Gallery','#gallery');

INSERT INTO `sections` (`section_key`,`title`,`subtitle`,`content`,`is_visible`,`sort_order`) VALUES
('slideshow','Featured Moments','A rolling showcase of highlights','',1,1),
('about','About Me','The person behind the lens','Write your story here from Admin Panel > Sections. Tell visitors who you are, what you do and what inspires you.',1,2),
('gallery','Photo Gallery','Browse every memory by category','',1,3),
('visitor_photos','Visitor Photos','Moments shared by our visitors','Register for free and share your own photo with everyone who visits.',1,4),
('contact','Get In Touch','Say hello - I reply quickly','Have a question or a project in mind? Send a message using the form.',1,5);

INSERT INTO `gallery_categories` (`name`,`sort_order`) VALUES ('Portraits',1),('Events',2),('Travel',3);

-- ---------------------- DEMO CONTENT (optional) ----------------------
-- Delete everything below this line if you want a clean, empty site.
-- Demo visitor login: demo.visitor@example.com / Visitor@123
UPDATE `hero_profile` SET
  person_name = 'Aarav Sharma',
  designation = 'Photographer & Web Storyteller',
  tagline = 'Every photo has a story - share yours too.',
  short_bio = 'Welcome! This is a demo of the Visitor Photo Slideshow website. Watch the slideshow, browse the gallery, then register as a visitor and add your own photo to the wall.',
  photo = 'uploads/hero/sample_person.jpg',
  button_text = 'Explore Gallery', button_link = '#gallery'
WHERE id = 1;

UPDATE `sections` SET subtitle = 'Highlights rolling automatically - loaded with AJAX' WHERE section_key = 'slideshow';
UPDATE `sections` SET title = 'About This Project', subtitle = 'A simple, professional photo website with an admin panel',
  image = 'uploads/about/sample_about.jpg',
  content = 'Visitor Photo Slideshow is a complete website built with core PHP, MySQL, JavaScript, CSS and AJAX - no framework.\n\nVisitors can enjoy the photo slideshow and gallery, send a message, or register for a free account to upload their own photo. Uploaded photos are checked by the site owner before they are shown to everyone.\n\nThe site owner logs in to the Admin Panel to change every part of this page - the person photo and text, slides, gallery, section content, colours and contact details - without touching any code.'
WHERE section_key = 'about';
UPDATE `sections` SET subtitle = 'Filter by category and click any photo to enlarge' WHERE section_key = 'gallery';
UPDATE `sections` SET subtitle = 'Photos shared by registered visitors',
  content = 'Create a free visitor account, upload your photo and it will appear here once the admin approves it.' WHERE section_key = 'visitor_photos';
UPDATE `sections` SET content = 'Questions, feedback or a project idea? Send a message - it is saved in the database and shown to the admin in the Messages page.' WHERE section_key = 'contact';

UPDATE `site_settings` SET setting_value = 'Aarav Sharma Photography' WHERE setting_key = 'site_title';
UPDATE `site_settings` SET setting_value = 'hello@example.com' WHERE setting_key = 'contact_email';

INSERT INTO `slides` (`title`,`caption`,`image`,`sort_order`,`is_active`) VALUES
('Golden Hour','Warm light over the hills at sunset','uploads/slides/sample_slide_1.jpg',1,1),
('Morning Lake','Calm water and a fresh blue sky','uploads/slides/sample_slide_2.jpg',2,1),
('Starry Dusk','The last light before the night begins','uploads/slides/sample_slide_3.jpg',3,1),
('Pink Horizon','A soft evening sky after the rain','uploads/slides/sample_slide_4.jpg',4,1),
('Ocean Hills','Where the green hills meet the sea','uploads/slides/sample_slide_5.jpg',5,1);

INSERT IGNORE INTO `gallery_categories` (`name`,`sort_order`) VALUES ('Sunsets',4),('Hills',5),('Dusk & Night',6);
INSERT INTO `gallery_images` (`category_id`,`title`,`image`,`sort_order`) VALUES
((SELECT id FROM gallery_categories WHERE name='Sunsets'),'Amber Sky','uploads/gallery/sample_gallery_1.jpg',1),
((SELECT id FROM gallery_categories WHERE name='Hills'),'Green Layers','uploads/gallery/sample_gallery_2.jpg',2),
((SELECT id FROM gallery_categories WHERE name='Dusk & Night'),'Blue Hour','uploads/gallery/sample_gallery_3.jpg',3),
((SELECT id FROM gallery_categories WHERE name='Sunsets'),'Rose Evening','uploads/gallery/sample_gallery_4.jpg',4),
((SELECT id FROM gallery_categories WHERE name='Hills'),'Teal Valley','uploads/gallery/sample_gallery_5.jpg',5),
((SELECT id FROM gallery_categories WHERE name='Hills'),'Spring Meadow','uploads/gallery/sample_gallery_6.jpg',6),
((SELECT id FROM gallery_categories WHERE name='Dusk & Night'),'Violet Dusk','uploads/gallery/sample_gallery_7.jpg',7),
((SELECT id FROM gallery_categories WHERE name='Sunsets'),'Orange Glow','uploads/gallery/sample_gallery_8.jpg',8),
((SELECT id FROM gallery_categories WHERE name='Hills'),'Misty Ridge','uploads/gallery/sample_gallery_9.jpg',9);

INSERT INTO `users` (`full_name`,`email`,`password_hash`,`avatar`,`last_login_at`) VALUES
('Demo Visitor','demo.visitor@example.com','$2y$10$IsfzdFq347yQxFf7IAPrTuabeAkqWUrzAzWIljAeADpdsceG3Xhcq','uploads/avatars/sample_demo_user.jpg',NOW());
INSERT INTO `visitor_photos` (`user_id`,`title`,`caption`,`image`,`status`,`reviewed_at`) VALUES
((SELECT id FROM users WHERE email='demo.visitor@example.com'),'My Evening Walk','Taken near my home last week','uploads/visitors/sample_visitor_1.jpg','approved',NOW()),
((SELECT id FROM users WHERE email='demo.visitor@example.com'),'Hills After Rain','Love this colour of the sky','uploads/visitors/sample_visitor_2.jpg','approved',NOW()),
((SELECT id FROM users WHERE email='demo.visitor@example.com'),'Waiting For Approval','Shows the pending status in admin','uploads/visitors/sample_visitor_3.jpg','pending',NULL);

INSERT INTO `contact_messages` (`name`,`email`,`subject`,`message`,`ip_address`,`is_read`) VALUES
('Priya Patel','priya@example.com','Great website','I loved the slideshow. How can I upload my own photo?','127.0.0.1',0),
('Rohan Mehta','rohan@example.com','Collaboration','Can we work together on an event shoot next month?','127.0.0.1',1);

INSERT INTO `visitors` (`ip_address`,`user_agent`,`visited_at`) VALUES
('127.0.0.1','demo',NOW() - INTERVAL 6 DAY),('127.0.0.1','demo',NOW() - INTERVAL 6 DAY),
('127.0.0.1','demo',NOW() - INTERVAL 5 DAY),('127.0.0.1','demo',NOW() - INTERVAL 5 DAY),('127.0.0.1','demo',NOW() - INTERVAL 5 DAY),
('127.0.0.1','demo',NOW() - INTERVAL 4 DAY),('127.0.0.1','demo',NOW() - INTERVAL 3 DAY),('127.0.0.1','demo',NOW() - INTERVAL 3 DAY),
('127.0.0.1','demo',NOW() - INTERVAL 3 DAY),('127.0.0.1','demo',NOW() - INTERVAL 3 DAY),('127.0.0.1','demo',NOW() - INTERVAL 2 DAY),
('127.0.0.1','demo',NOW() - INTERVAL 2 DAY),('127.0.0.1','demo',NOW() - INTERVAL 1 DAY),('127.0.0.1','demo',NOW() - INTERVAL 1 DAY),
('127.0.0.1','demo',NOW() - INTERVAL 1 DAY),('127.0.0.1','demo',NOW() - INTERVAL 1 DAY),('127.0.0.1','demo',NOW());

-- ---- Live display demo: two earlier guests with photos (play in the general rotation) ----
INSERT INTO `guests` (`display_name`,`consent_version`,`consent_at`,`visit_count`) VALUES
('Priya Patel', SHA2((SELECT setting_value FROM site_settings WHERE setting_key='consent_text'),256), NOW(), 2),
('Rohan Mehta', SHA2((SELECT setting_value FROM site_settings WHERE setting_key='consent_text'),256), NOW(), 1);
INSERT INTO `guest_photos` (`guest_id`,`image`,`size_bytes`,`width`,`height`,`sha256`) VALUES
((SELECT id FROM guests WHERE display_name='Priya Patel'),'uploads/guests/demo_1.jpg',60000,800,600,SHA2('demo_1',256)),
((SELECT id FROM guests WHERE display_name='Priya Patel'),'uploads/guests/demo_3.jpg',60000,800,650,SHA2('demo_3',256)),
((SELECT id FROM guests WHERE display_name='Rohan Mehta'),'uploads/guests/demo_5.jpg',60000,800,560,SHA2('demo_5',256)),
((SELECT id FROM guests WHERE display_name='Rohan Mehta'),'uploads/guests/demo_8.jpg',60000,800,1000,SHA2('demo_8',256));
