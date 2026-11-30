# Visitor Photo Slideshow
1. Upload everything to your web root.
2. Import `database/visitor_photo_slideshow.sql` in MySQL / phpMyAdmin.
3. Edit DB credentials in `config/config.php`.
4. Make `uploads/` writable.
5. Visitors can register at `/user/register.php` and upload photos at `/user/dashboard.php`; approve them in Admin > Visitor Photos.
6. Visit `/admin/login.php` - login `admin` / `admin`, then set a new password.

Demo content (sample photos, text, demo visitor `demo.visitor@example.com` / `Visitor@123`) is included in the SQL file. To start with an empty site, delete the DEMO CONTENT block at the end of the SQL before importing.

Upgrading from v1? Import `database/upgrade_v2_visitor_role.sql` only.

Start with `docs/PROJECT_EXPLANATION.md` (plain-language guide, demo script, viva Q&A). Full documentation: `docs/PROJECT_FLOW.md`, `docs/DATABASE_SCHEMA.md`, `docs/DATA_DICTIONARY.md`.
