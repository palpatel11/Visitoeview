# Database Schema - `visitor_photo_slideshow`

Engine InnoDB, charset utf8mb4 / utf8mb4_unicode_ci. File: `database/visitor_photo_slideshow.sql`.

## Entity relationship

```
admins                 (standalone - authentication)
login_attempts         (standalone - brute-force log, keyed by IP)
site_settings          (key/value - global configuration)
hero_profile           (single row, id = 1 - person at top of page)
sections               (one row per page section: slideshow, about, gallery, contact)
slides                 (standalone - slideshow photos)
gallery_categories 1 ──< gallery_images      (ON DELETE SET NULL)
users (visitor role) 1 ──< visitor_photos    (ON DELETE CASCADE)
guests 1 ──< guest_devices / guest_photos / spotlights ──< spotlight_photos >── guest_photos  (live slideshow, all CASCADE)
contact_messages       (standalone - visitor messages)
visitors               (standalone - visit log)
```

```mermaid
erDiagram
    gallery_categories ||--o{ gallery_images : "has"
    users ||--o{ visitor_photos : "uploads"
    users { int id PK }
    visitor_photos { int id PK }
    admins { int id PK }
    hero_profile { tinyint id PK }
    sections { int id PK }
    slides { int id PK }
    site_settings { varchar setting_key PK }
    contact_messages { int id PK }
    visitors { bigint id PK }
    login_attempts { bigint id PK }
    gallery_categories { int id PK }
    gallery_images { int id PK }
```

## Tables at a glance

| Table | Purpose | Key / index |
|---|---|---|
| admins | Admin accounts | PK id, UNIQUE username |
| site_settings | Global settings | PK setting_key |
| hero_profile | Person photo & intro | PK id (always 1) |
| sections | Editable page sections | PK id, UNIQUE section_key |
| slides | Slideshow images | PK id, IDX (is_active, sort_order) |
| gallery_categories | Gallery filters | PK id, UNIQUE name |
| gallery_images | Gallery photos | PK id, FK category_id, IDX (is_active, sort_order) |
| users | Registered visitors (role = visitor) | PK id, UNIQUE email |
| visitor_photos | Photos uploaded by visitors (moderated) | PK id, FK user_id, IDX (status, created_at) |
| guests / guest_devices / guest_photos | Live slideshow visitors, their devices and photos | see DATA_DICTIONARY |
| spotlights / spotlight_photos | "Play this now" queue read by the display | PK id (play order) |
| contact_messages | Visitor messages | PK id, IDX (is_read, created_at) |
| visitors | Visit log | PK id, IDX visited_at |
| login_attempts | Failed-login log | PK id, IDX (ip_address, attempted_at) |

Full column definitions: see `DATA_DICTIONARY.md` and the `.sql` file.
