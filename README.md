# Visitor Photo Slideshow

A web app for events: each visitor enters their **name** and uploads **photos** from their phone; the moment the upload completes the photo **plays on a big screen** (smart-TV browser or computer display) for a configurable number of seconds. If the person **comes back**, their earlier photos play too. An admin panel controls everything.

> **Deployed link:** _add your URL here if deployed_ (e.g. `https://your-host.example/`)
> **Screens:** `/share.php` (phone) - `/display.php` (TV) - `/admin/` (organiser) - `/` (website with gallery)

## What it does

| Who | Page | What happens |
|---|---|---|
| Visitor (phone) | `/share.php` | Enters name, ticks the **consent** box, picks 1-5 photos -> progress bar -> "You're on the screen!" and a personal **recovery code** |
| Returning visitor | `/share.php` | Recognised automatically ("Welcome back, Asha!"); name/consent not asked again; can see and **delete** own photos or **forget me** |
| TV / computer | `/display.php` | Full-screen slideshow. New uploads jump the queue; a returning visitor's earlier photos play right after the new one; otherwise a random rotation of all photos |
| Organiser | `/admin/` | Hide / delete any photo, delete a guest, set seconds-per-photo, retention days, consent text, limits; plus the website CMS (hero, slides, gallery, sections) |

Design questions required by the brief (details in [ARCHITECTURE.md](ARCHITECTURE.md) and [ASSUMPTIONS.md](ASSUMPTIONS.md)):

* **Returning visitor** - random 256-bit cookie per device (only its SHA-256 is stored) + a personal **recovery code** for new devices. No face recognition, no IP matching, no email.
* **Privacy & consent** - explicit versioned consent before the first upload; photos are re-encoded (**EXIF/GPS removed**); visitor can delete one photo or everything; auto-delete after N days (default 30); admin can hide/delete instantly; only name + photos are stored.
* **Validation, limits, concurrency** - real MIME check + decode, max 5 MB/file, 25 MP, 5 files/request, 30 photos/visitor, 60 photos/hour/IP; images are validated **before** any DB lock; one short transaction per upload; per-visitor row lock; atomic file writes; ordered "spotlight" queue so simultaneous uploads all play, none lost (tested with 12 parallel visitors).

## Tech stack

Core **PHP 8** (no framework) - **MySQL / MariaDB** via PDO - vanilla **JavaScript** (fetch/XHR, polling), **CSS** - **GD** for image processing. Tests: plain PHP runner, curl, Node + jsdom. Why this stack: see [ARCHITECTURE.md](ARCHITECTURE.md#1-stack-choice).

## Quick start (local)

Requirements: PHP 8.1+ with `pdo_mysql`, `gd`, `mbstring`, `fileinfo`, `exif`; MySQL 5.7+/MariaDB 10.3+.

```bash
git clone <this repo> && cd visitor-photo-slideshow
cp .env.example .env                 # then edit DB_USER / DB_PASS
mysql -u root -p < database/visitor_photo_slideshow.sql      # creates DB + tables + demo content
chmod -R 775 uploads                 # web server must be able to write here
php -S 0.0.0.0:8000                  # or point Apache/Nginx at this folder
```

Open <http://localhost:8000/display.php> on the TV/computer and <http://localhost:8000/share.php> on a phone (same network: use the computer's IP).

* Admin: <http://localhost:8000/admin/login.php> - **admin / admin**, you are forced to choose a new password at first login.
* Demo data (sample photos + demo guests) is at the end of the SQL file under "DEMO CONTENT"; delete that block for an empty site. The images are generated placeholders.
* Upgrading an older install: import `database/upgrade_v2_visitor_role.sql` then `database/upgrade_v3_guest_slideshow.sql`.

### Production notes
* Use **HTTPS** (cookies are marked `Secure` automatically).
* Apache: `.htaccess` files are included (block `config/`, `includes/`, `database/`, `.env`; no PHP execution in `uploads/`). **Nginx:** add equivalent `location` deny rules.
* Raise `upload_max_filesize` / `post_max_size` in php.ini to at least `MAX_FILES_PER_UPLOAD x MAX_UPLOAD_MB` (default 25 MB).
* Daily retention job: `0 3 * * * php /path/to/cron/purge.php` (also runs opportunistically).

## Configuration (`.env`)

See [.env.example](.env.example). Limits: `MAX_UPLOAD_MB`, `MAX_FILES_PER_UPLOAD`, `MAX_IMAGE_PIXELS`, `GUEST_MAX_PHOTOS`, `UPLOADS_PER_HOUR_IP`, `DISPLAY_MAX_EDGE`. Display duration, retention, consent text and replay count are set in **Admin > Site Settings**.

## Tests

```bash
cd tests && npm install && cd ..           # only for the display-screen test (jsdom)
TEST_DB_USER=root TEST_DB_PASS=secret bash tests/run_all.sh
```
113 automated checks (unit 29, end-to-end 45, page smoke 32, display logic 7) - results in [tests/RESULTS.txt](tests/RESULTS.txt); manual device test plan in [tests/TEST_PLAN.md](tests/TEST_PLAN.md).

## Repository map

```
share.php  display.php  index.php        visitor page - TV screen - public website
api/       upload.php guest.php display.php slides.php contact.php   (JSON/AJAX)
includes/  guest.php images.php guest_lib.php auth.php functions.php db.php bootstrap.php
admin/     guest-photos.php settings.php ... (CMS + moderation)       user/  optional registered accounts
database/  visitor_photo_slideshow.sql  upgrade_v2*.sql  upgrade_v3*.sql  sample_data.sql
cron/purge.php   tests/   docs/   ASSUMPTIONS.md  ARCHITECTURE.md  AI_LOG.md
```

## Known limitations
Photos are published instantly (no automatic content moderation - admin can remove after the fact); HEIC files are not accepted by the server (most phones convert to JPEG when choosing from the browser); animated GIFs become still images; one global wall (no separate rooms); polling (about 2 s latency) instead of WebSockets. See [ASSUMPTIONS.md](ASSUMPTIONS.md).
