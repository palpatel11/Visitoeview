# Visitor Photo Slideshow - Project Structure & Flow

Core PHP 8 (PDO) + MySQL/MariaDB + vanilla JavaScript, CSS and AJAX. No MVC framework.

## 1. Directory structure

```
/ (web root)
├── index.php                     Public visitor page (hero photo, slideshow, about, gallery, contact)
├── .htaccess                     Disables directory listing, blocks .sql/.md/.log
├── user/                         VISITOR ROLE
│   ├── register.php              Visitor registration
│   ├── login.php / logout.php    Visitor sign-in / sign-out
│   ├── dashboard.php             Upload / view / delete own photos (+ approval status)
│   ├── profile.php               Edit name, profile picture, change password
│   └── partials/header.php, footer.php
├── api/
│   ├── slides.php                AJAX (GET)  -> JSON list of active slides + interval
│   └── contact.php               AJAX (POST) -> saves a contact message (CSRF, honeypot, rate limit)
├── admin/
│   ├── login.php                 Admin sign-in (5 failed attempts / 15 min lockout per IP)
│   ├── logout.php
│   ├── change-password.php       Forced on first login; also change username later
│   ├── dashboard.php             Stats, 7-day visit chart, recent messages
│   ├── hero.php                  Person photo, name, designation, tagline, bio, button
│   ├── slides.php                Slideshow CRUD (upload, edit, order, activate)
│   ├── gallery.php               Gallery photos (multi-upload) + categories
│   ├── visitor-photos.php        Moderate visitor photos (approve / reject / delete)
│   ├── users.php                 Registered visitors (enable / disable / delete)
│   ├── sections.php              Titles / text / visibility / order of each page section
│   ├── settings.php              Site title, colour, interval, contact info, social links
│   ├── messages.php              Visitor messages (read / delete)
│   ├── ajax.php                  Admin AJAX actions (toggle / delete / mark read)
│   └── partials/header.php, footer.php
├── includes/
│   ├── bootstrap.php             Loads config, session, db, helpers, auth (include first)
│   ├── db.php                    PDO singleton
│   ├── functions.php             e(), url(), csrf, flash, settings, upload_image(), json_out()
│   └── auth.php                  Admin + visitor login, lockout, require_admin(), require_user()
├── config/config.php             DB credentials, upload limits, auto BASE_URL
├── assets/
│   ├── css/style.css             Public theme (responsive)
│   ├── css/admin.css             Admin theme
│   ├── css/user.css              Visitor pages theme
│   ├── js/main.js                Slider (AJAX), gallery filter, lightbox, contact AJAX, reveal
│   ├── js/admin.js               Toggle/delete/approve via AJAX, image preview, mobile menu
│   └── js/user.js                Image previews for visitor upload / profile
├── uploads/{hero,slides,gallery,about,visitors,avatars}/   Uploaded images (script execution blocked by .htaccess)
├── database/visitor_photo_slideshow.sql   Fresh install (includes visitor role)
├── database/sample_data.sql               Optional demo content (already inside the main SQL)
├── database/upgrade_v2_visitor_role.sql   Only for installs made BEFORE the visitor role was added
└── docs/                         PROJECT_EXPLANATION.md, PROJECT_FLOW.md, DATABASE_SCHEMA.md, DATA_DICTIONARY.md
```

## 2. Installation

1. Upload all files to the server's web root (or any sub-folder - the base URL is auto-detected).
2. Import `database/visitor_photo_slideshow.sql` (creates database `visitor_photo_slideshow`, tables and seed data).
   *Upgrading an existing install?* Import only `database/upgrade_v2_visitor_role.sql` instead, then copy the new/changed files.
3. Edit `config/config.php` (`DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`).
4. Make `uploads/` and its sub-folders writable (`chmod -R 755`, or 775 if the web user differs).
5. Open `/admin/login.php` -> **admin / admin** -> you are forced to set a new password.
6. Add the person photo (Hero), slides, gallery photos; edit sections and settings.

Requirements: PHP 7.4+ (8.x recommended) with `pdo_mysql`, `fileinfo`; MySQL 5.7+/MariaDB 10.3+; Apache (`.htaccess`) - for Nginx deny `uploads/*.php`, `config/`, `includes/`, `database/`, `docs/` in the server block.

## 3. Visitor flow

```
Browser -> index.php
   ├─ start session, log 1 visit per session (visitors)
   ├─ load hero_profile, sections, gallery_categories, gallery_images, settings
   ├─ render: Nav -> HERO (person photo) -> Slideshow -> About -> Gallery -> Contact -> Footer
   ├─ main.js -> AJAX GET api/slides.php -> builds slider (autoplay, arrows, dots, swipe)
   ├─ Gallery: category chips filter items client-side; click opens lightbox
   └─ Contact form -> AJAX POST api/contact.php -> validate -> contact_messages -> JSON reply
```

## 3a. Live slideshow flow (assignment feature)

See [../ARCHITECTURE.md](../ARCHITECTURE.md) for diagrams. Short version:
`share.php` (name + consent + photos) -> `api/upload.php` (validate, re-encode, one transaction) -> `spotlights` row -> `display.php` polls `api/display.php` every 2 s -> new photo plays for N seconds, then the visitor's earlier photos, then the general rotation. Returning visitors are recognised by a cookie (hashed in `guest_devices`) or a recovery code.

## 3b. Visitor (user role) flow

```
index.php nav: [Login] [Register]  (or [My Photos] [Logout] when signed in)
register.php -> validate (name, unique email, password >= 8) -> INSERT users -> auto login -> user/dashboard.php
login.php    -> password_verify, is_active check, 5-failure / 15-min lockout (scope = 'user')
dashboard.php-> upload photo(s) -> visitor_photos.status = 'pending' (or 'approved' if auto-approve is ON)
                limit per visitor = setting visitor_max_photos; visitor can delete own photos
profile.php  -> change name / profile picture / password
Admin approves -> photo appears in the "Visitor Photos" section of index.php with uploader name + avatar
```

Roles: **admin** (table `admins`, back-office) and **visitor** (table `users`, `role = 'visitor'`). The two sessions are independent and
a visitor can never open `/admin/`. Admin controls: Settings -> *Allow visitor registration*, *Publish visitor photos without approval*, *Max photos per visitor*.

## 4. Admin flow

```
login.php -> verify password_hash -> lockout check
   ├─ must_change_password = 1 ? -> change-password.php (blocks all other pages) -> dashboard
   └─ dashboard.php
        ├─ Hero      -> UPDATE hero_profile (+ upload/replace photo)
        ├─ Slideshow -> INSERT/UPDATE/DELETE slides (+ AJAX toggle/delete)
        ├─ Gallery   -> categories + multi upload; edit title/category/order; AJAX toggle/delete
        ├─ Sections  -> UPDATE sections (title, subtitle, content, image, visible, order)
        ├─ Visitor Photos -> approve / reject / delete (AJAX)
        ├─ Visitors (Users) -> enable / disable / delete account + its photos (AJAX)
        ├─ Settings  -> UPSERT site_settings
        ├─ Messages  -> read / delete (AJAX)
        └─ Account   -> change username / password
```

## 5. Security measures

- Prepared statements (PDO) everywhere; output escaped with `e()`.
- Passwords stored with `password_hash()` (bcrypt); session ID regenerated on login.
- CSRF token on every POST form and AJAX request.
- Login lockout, contact-form honeypot and 30 s rate limit.
- Upload validation: size, real MIME via `finfo`, `getimagesize`, random file names, PHP execution blocked in `uploads/`.
- Visitor accounts: bcrypt passwords, separate lockout scope, moderation before publishing, honeypot on registration, own-photo-only deletes.
- Forced default-password change (default password cannot be reused).
- `config/`, `includes/`, `database/`, `docs/` denied by `.htaccess`.
