-- ============================================================
-- OPTIONAL DEMO CONTENT - makes the website look complete for a demo / explanation.
-- Already included at the end of visitor_photo_slideshow.sql (fresh installs).
-- Existing installs: import this file ONCE (needs the sample images in /uploads, shipped in the zip).
-- Demo visitor login: demo.visitor@example.com / Visitor@123
-- ============================================================
USE `visitor_photo_slideshow`;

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
