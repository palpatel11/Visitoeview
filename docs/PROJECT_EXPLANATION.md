# Visitor Photo Slideshow - Project Explanation Guide

Use this guide to **understand, present and defend** the project. It starts in plain words and goes step by step.

---

## 1. The project in one minute

> "Visitor Photo Slideshow is a dynamic website built with **core PHP, MySQL, JavaScript, CSS and AJAX**. The home page shows a person's photo at the top, an automatic photo slideshow, a gallery with category filters, a visitor-photo wall and a contact form. The owner manages **every section** from a password-protected **admin panel**. Visitors can **register, log in and upload their own photos**, which appear on the site after the admin approves them."

**Why it is useful:** a normal HTML site must be edited in code every time something changes. Here the content lives in a **database**, so the owner changes text, photos and settings from a browser - no programming needed.

**Why no framework:** the aim is to show how a real web application works at its base - requests, sessions, SQL, file uploads, security - without a framework hiding the details.

## 2. Objectives

1. Show a professional, attractive page with the person's photo at the top and a gallery.
2. Let the admin update each section without editing code.
3. Add a **visitor role**: register, login, upload photos.
4. Keep the system secure (password hashing, CSRF, safe uploads, moderation).
5. Keep it simple enough to install on any PHP + MySQL hosting.

## 3. Who uses it (roles)

| Role | Can do | Cannot do |
|---|---|---|
| **Guest** (not logged in) | View slideshow, gallery, visitor photos; send a contact message; register / log in | Upload photos |
| **Visitor** (registered user) | Everything a guest can + upload / delete **own** photos, edit profile & picture, change password | Open the admin panel; see other people's pending photos |
| **Admin** | Edit hero, slides, gallery, sections, settings; approve/reject visitor photos; manage visitor accounts; read messages | - |

Admin and visitor are stored in **different tables** (`admins`, `users`) with **separate login sessions**, so a visitor can never reach `/admin/`.

## 4. Feature list

**Public page (`index.php`)**
- Hero: person's photo (circular, top of page), name, role, tagline, button.
- Slideshow: auto-play, arrows, dots, swipe on phones, data loaded by **AJAX**.
- About section, Gallery (category filter chips + full-screen viewer), Visitor Photos wall.
- Contact form sent by **AJAX** (no page reload).
- Login / Register buttons in the top menu; responsive design; theme colour from settings.

**Visitor area (`/user/`)** - register, login, upload photos (multiple), see status *Pending / Approved / Rejected*, delete own photos, profile & password.

**Admin panel (`/admin/`)** - dashboard with visit chart, hero editor, slides CRUD, gallery + categories, sections editor, visitor-photo moderation, visitor accounts, messages, site settings, change username/password.

## 5. Technology and why each is used

| Technology | Role in the project |
|---|---|
| **PHP 8 (core)** | Server-side logic: pages, login, validation, file upload |
| **MySQL + PDO** | Stores all content; PDO prepared statements stop SQL injection |
| **JavaScript** | Slider, filters, lightbox, AJAX calls, image previews |
| **AJAX (`fetch`)** | Loads slides, sends contact form, toggles/deletes/approves in admin without reloading |
| **CSS (Grid/Flexbox)** | Responsive professional layout, animations |
| **Apache `.htaccess`** | Blocks direct access to config/includes/SQL; stops PHP running in `uploads/` |

## 6. How it works - architecture

There is no MVC framework. Each page is a PHP file that follows the same simple pattern:

```
1. include includes/bootstrap.php   -> config + session + database + helper functions
2. check permission                  -> require_admin() / require_user()
3. if POST: verify CSRF, validate, run SQL, flash message, redirect
4. read data with SQL (SELECT)
5. print HTML (all output escaped with e())
```

```
 Browser ──► index.php ──► includes/bootstrap.php ──► MySQL (PDO)
    ▲             │
    │             └─► HTML + CSS + main.js
    └──── AJAX ──► api/slides.php (JSON)   api/contact.php (JSON)
```

### Example: what happens when a visitor sends the contact form
1. `main.js` stops the normal submit and sends the data with `fetch()` to `api/contact.php`, adding the CSRF token in a header.
2. `contact.php` checks: POST method, CSRF token, hidden honeypot field, 30-second rate limit, valid email, message length.
3. It saves the row in `contact_messages` with a prepared statement and returns JSON `{success:true, message:"..."}`.
4. JavaScript shows the message on the page - **no reload**.
5. Later the admin sees it in *Admin > Messages* (with an unread badge).

### Example: visitor photo journey
`Register -> user/dashboard.php upload -> file validated and saved in uploads/visitors -> row in visitor_photos (status = pending) -> admin clicks Approve (AJAX) -> status = approved -> photo appears on index.php with the uploader's name and avatar`.

## 7. File-by-file guide

| File / folder | What it does |
|---|---|
| `config/config.php` | DB login, upload limit, timezone, auto-detects `BASE_URL` so it works in any folder |
| `includes/bootstrap.php` | First include on every page: starts the session and loads everything |
| `includes/db.php` | Creates one PDO connection (`db()`) |
| `includes/functions.php` | `e()` escape, `url()`, CSRF helpers, flash messages, `setting()`, `upload_image()`, `json_out()` |
| `includes/auth.php` | Admin + visitor login, lockout after 5 failures, `require_admin()`, `require_user()` |
| `index.php` | Public page - reads DB and prints every section |
| `api/slides.php`, `api/contact.php` | AJAX endpoints returning JSON |
| `admin/*.php` | One file per admin screen (hero, slides, gallery, sections, settings, messages, visitor-photos, users) |
| `admin/ajax.php` | Small endpoint for toggle / delete / approve actions |
| `user/*.php` | Visitor register, login, dashboard, profile, logout |
| `assets/js/main.js` | Public-site JavaScript |
| `assets/js/admin.js`, `user.js` | Admin / visitor helpers (AJAX actions, image preview) |
| `assets/css/*.css` | Styles for public, admin, visitor pages |
| `uploads/` | Uploaded images (hero, slides, gallery, about, visitors, avatars) |
| `database/*.sql` | Schema + seed + optional demo data |

## 8. Database in simple words

- **admins** - who can enter the admin panel (password stored as a hash, not text).
- **users** - registered visitors. **visitor_photos** - their uploads, each with a *status*. One user has many photos (foreign key, `ON DELETE CASCADE`: delete a user and their photos go too).
- **hero_profile** - one row: the person at the top of the page.
- **sections** - one row per page section (title, subtitle, text, visible yes/no, order).
- **slides**, **gallery_categories**, **gallery_images** - slideshow and gallery. A category has many images (`ON DELETE SET NULL`).
- **site_settings** - key/value pairs (site title, colour, slide speed, contact info, registration on/off...).
- **contact_messages**, **visitors** (visit log), **login_attempts** (anti brute-force).

Full details: `DATABASE_SCHEMA.md` and `DATA_DICTIONARY.md`.

## 9. Security - what to say when asked

| Threat | Protection used |
|---|---|
| SQL injection | PDO prepared statements everywhere |
| XSS (script injection) | Every output escaped with `htmlspecialchars` via `e()` |
| Password theft | `password_hash()` / `password_verify()` (bcrypt); never stored as plain text |
| CSRF (forged forms) | Secret token in every form and AJAX request |
| Brute force login | 5 failed attempts per IP -> 15-minute lock (separate for admin and visitors) |
| Session fixation | `session_regenerate_id()` after login; HttpOnly + SameSite cookies |
| Malicious upload | Size limit, real MIME check (`finfo`), `getimagesize`, random file names, PHP execution blocked in `uploads/` |
| Default password | Admin is **forced** to change `admin/admin` at first login |
| Spam | Honeypot field + 30-second rate limit + admin approval of visitor photos |
| File exposure | `.htaccess` denies `config/`, `includes/`, `database/`, `docs/` |

## 10. 5-minute demo script

*(Import the SQL first - it already contains demo content.)*

1. **Home page (1 min):** point out the person photo at the top, scroll: slideshow auto-plays (mention AJAX loads it), gallery filter chips, click a photo for the viewer.
2. **Register (1 min):** click **Register**, create an account, land on *My Photos*, upload a photo - show the **Pending** badge.
3. **Admin (1.5 min):** open `/admin/login.php`, login `admin / admin` -> the **forced password change** appears (security point). Open **Visitor Photos**, **Approve** the photo.
4. **Back on the site (30 s):** refresh - the photo is on the Visitor Photos wall with the uploader's name.
5. **Edit content (1 min):** *Admin > Hero* change the name or photo; *Settings* change the theme colour and slide speed; refresh the home page to show instant changes. Mention *Messages* and the *Dashboard* chart.

Demo accounts: admin = `admin / admin` (must be changed at first login); visitor = `demo.visitor@example.com / Visitor@123`.

## 11. Likely viva / interview questions

1. **Why PHP without a framework?** To demonstrate fundamentals; the structure (includes + one file per page) keeps it readable. A framework would be better for very large projects.
2. **What is AJAX and where is it used?** Sending/receiving data without reloading the page - slideshow data, contact form, admin toggles/deletes/approvals.
3. **How do you prevent SQL injection?** Prepared statements with bound parameters (PDO).
4. **How are passwords stored?** bcrypt hash via `password_hash`; verified with `password_verify`.
5. **What is CSRF and how is it handled?** An attacker site tricks your browser into sending a request; we require a secret per-session token on each POST.
6. **How do you secure file upload?** Size, real MIME type, image check, random filename, no PHP execution in `uploads/`.
7. **Difference between admin and visitor?** Different tables, sessions and permissions; visitor can only manage own photos.
8. **Why moderation?** Public uploads can contain unwanted content; admin approval keeps the site professional. It can be turned off in Settings.
9. **How does the site work in any folder?** `config.php` detects `BASE_URL` from the document root.
10. **What happens when a category is deleted?** Its images remain with `category_id = NULL` (`ON DELETE SET NULL`).
11. **What if a user is deleted?** Their photos are removed from the DB (`CASCADE`) and their files are deleted from disk by `delete_user_files()`.
12. **How is the first-login password change enforced?** `admins.must_change_password = 1`; `require_admin()` redirects every page to `change-password.php` until it is cleared.
13. **How would you scale it?** Add image resizing/thumbnails, caching, pagination, email verification and password reset, CDN for images.
14. **Is it normalised?** Yes - repeating data (categories, users) is in separate tables linked by foreign keys.

## 12. Limitations and future scope

- No email verification / "forgot password" (needs a mail server).
- Images are stored as uploaded (no automatic thumbnails/resizing).
- Single admin role; could add editor roles.
- Could add likes/comments on visitor photos, pagination, multi-language, and a REST API for a mobile app.

## 13. Glossary

- **Session** - server-side memory that remembers a logged-in user between pages.
- **Hash** - one-way scrambled form of a password.
- **Prepared statement** - SQL with placeholders so user input can never change the query.
- **CRUD** - Create, Read, Update, Delete.
- **Foreign key** - a column that links a row to a row in another table.
- **JSON** - lightweight text format for sending data between server and JavaScript.
- **Moderation** - reviewing user content before publishing.
