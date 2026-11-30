# Data Dictionary

Legend: **PK** primary key, **FK** foreign key, **UQ** unique, **NN** not null.

## admins
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | Admin ID |
| username | VARCHAR(50) | NN, UQ | Login name (default `admin`) |
| password_hash | VARCHAR(255) | NN | bcrypt hash from `password_hash()` |
| must_change_password | TINYINT(1) | NN, default 1 | 1 = forced change at next login |
| last_login_at | DATETIME | NULL | Last successful login |
| created_at / updated_at | TIMESTAMP | NN | Audit timestamps |

## site_settings
| Column | Type | Constraints | Description |
|---|---|---|---|
| setting_key | VARCHAR(60) | PK | e.g. site_title, primary_color, slide_interval, contact_email, contact_phone, contact_address, allow_registration (1/0), visitor_auto_approve (1/0), visitor_max_photos, facebook_url, instagram_url, twitter_url, linkedin_url, footer_text, meta_description |
| setting_value | TEXT | NULL | Value |
| updated_at | TIMESTAMP | NN | Last change |

## hero_profile
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | TINYINT UNSIGNED | PK, default 1 | Single-row table |
| person_name | VARCHAR(120) | NN | Name shown in hero |
| designation | VARCHAR(150) | NULL | Role / profession |
| tagline | VARCHAR(255) | NULL | Short headline |
| short_bio | TEXT | NULL | Intro paragraph |
| photo | VARCHAR(255) | NULL | Relative path `uploads/hero/...` |
| button_text / button_link | VARCHAR(60) / VARCHAR(255) | NULL | Call-to-action button |
| updated_at | TIMESTAMP | NN | Last change |

## sections
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| section_key | VARCHAR(30) | NN, UQ | slideshow / about / gallery / contact |
| title | VARCHAR(150) | NN | Section heading |
| subtitle | VARCHAR(255) | NULL | Sub-heading |
| content | TEXT | NULL | Body text (plain text, line breaks kept) |
| image | VARCHAR(255) | NULL | Optional image (used by about) |
| is_visible | TINYINT(1) | NN, default 1 | Show/hide on website |
| sort_order | SMALLINT | NN, default 0 | Order in admin list |
| updated_at | TIMESTAMP | NN | Last change |

## slides
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| title | VARCHAR(150) | NULL | Overlay title |
| caption | VARCHAR(300) | NULL | Overlay caption |
| image | VARCHAR(255) | NN | Path `uploads/slides/...` |
| sort_order | SMALLINT | NN, default 0 | Display order |
| is_active | TINYINT(1) | NN, default 1 | Published flag |
| created_at / updated_at | TIMESTAMP | NN | Audit |

## gallery_categories
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| name | VARCHAR(80) | NN, UQ | Category label |
| sort_order | SMALLINT | NN, default 0 | Filter-chip order |

## gallery_images
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| category_id | INT UNSIGNED | FK -> gallery_categories.id, NULL, ON DELETE SET NULL | Category |
| title | VARCHAR(150) | NULL | Caption |
| image | VARCHAR(255) | NN | Path `uploads/gallery/...` |
| sort_order | SMALLINT | NN, default 0 | Order |
| is_active | TINYINT(1) | NN, default 1 | Published flag |
| created_at | TIMESTAMP | NN | Upload time |

## users  (visitor role)
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | Visitor ID |
| full_name | VARCHAR(100) | NN | Display name |
| email | VARCHAR(150) | NN, UQ | Login email |
| password_hash | VARCHAR(255) | NN | bcrypt hash |
| avatar | VARCHAR(255) | NULL | Profile picture `uploads/avatars/...` |
| role | ENUM('visitor') | NN, default visitor | User role |
| is_active | TINYINT(1) | NN, default 1 | 0 = blocked by admin |
| last_login_at | DATETIME | NULL | Last login |
| created_at / updated_at | TIMESTAMP | NN | Audit |

## visitor_photos
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| user_id | INT UNSIGNED | NN, FK -> users.id, ON DELETE CASCADE | Uploader |
| title | VARCHAR(150) | NULL | Photo title |
| caption | VARCHAR(300) | NULL | Caption |
| image | VARCHAR(255) | NN | Path `uploads/visitors/...` |
| status | ENUM('pending','approved','rejected') | NN, default pending | Moderation state; only `approved` is public |
| reviewed_at | DATETIME | NULL | When admin reviewed |
| created_at | TIMESTAMP | NN | Upload time |

## contact_messages
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | INT UNSIGNED | PK, AI | |
| name | VARCHAR(100) | NN | Sender name |
| email | VARCHAR(150) | NN | Sender email |
| subject | VARCHAR(150) | NULL | Subject |
| message | TEXT | NN | Message body |
| ip_address | VARCHAR(45) | NULL | IPv4/IPv6 |
| is_read | TINYINT(1) | NN, default 0 | 0 = new |
| created_at | TIMESTAMP | NN | Sent time |

## visitors
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AI | |
| ip_address | VARCHAR(45) | NULL | Visitor IP |
| user_agent | VARCHAR(255) | NULL | Browser string |
| visited_at | TIMESTAMP | NN | One row per browser session |

## login_attempts
| Column | Type | Constraints | Description |
|---|---|---|---|
| id | BIGINT UNSIGNED | PK, AI | |
| ip_address | VARCHAR(45) | NN | Source IP |
| username | VARCHAR(50) | NULL | Username / email tried |
| scope | ENUM('admin','user') | NN, default admin | Which login form was used |
| attempted_at | TIMESTAMP | NN | Failed-attempt time (cleared after success) |
