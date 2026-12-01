# ARCHITECTURE

## 1. Stack choice

| Layer | Choice | Reasons | Alternatives considered |
|---|---|---|---|
| Server | **Core PHP 8**, one script per page/endpoint, shared `includes/` | Runs on any cheap host; the project brief for this codebase required core PHP (no MVC framework); easy to read and explain | Node + WebSockets (instant push, but needs a long-running process); Laravel (heavier than the problem) |
| Database | **MySQL / MariaDB** (InnoDB) | Needs transactions + row locks for concurrent uploads, foreign keys with cascade for "forget me" | SQLite (weak under concurrent writers), MongoDB (no need) |
| Real-time | **Short polling** every 2 s (`api/display.php`) | Works on every TV browser and shared hosting; trivial to reason about; 0.5 req/s per screen | WebSocket / Server-Sent Events: lower latency, but PHP-FPM + proxies often break them |
| Images | **GD**: decode -> orient -> resize -> re-encode JPEG | Proves the file is an image, strips EXIF, bounds size. GD ships with PHP | Imagick (not always installed), storing the original (privacy/security risk) |
| Storage | Local disk `uploads/guests/` (random names) + path in DB | Simple; atomic via rename. Swap for S3 later by changing two functions | Object storage (extra setup) |
| Front end | Vanilla JS + CSS, no build step | Nothing to compile on a TV; fast to load | React/Vue (unneeded) |
| Config | `.env` file, parsed by `config/config.php` | Secrets out of git | Hard-coded constants |
| Tests | Plain PHP runner + curl, Node/jsdom | No Composer/PHPUnit needed to run | PHPUnit, Playwright (heavier to install) |

## 2. Components

```mermaid
flowchart LR
  subgraph Phone["Visitor's phone (browser)"]
    S[share.php + share.js]
  end
  subgraph TV["TV / computer (browser)"]
    D[display.php + display.js]
  end
  subgraph Admin["Organiser (browser)"]
    A[admin/*.php]
  end
  subgraph Server["PHP application"]
    U[api/upload.php]
    G[api/guest.php]
    P[api/display.php]
    L1[includes/guest.php<br/>upload handler, identity, retention]
    L2[includes/images.php<br/>validate + re-encode]
    L3[includes/guest_lib.php<br/>name, token, recovery code]
    C[cron/purge.php]
  end
  DB[(MySQL)]
  FS[(uploads/guests/*.jpg)]

  S -- "POST name + photos + consent" --> U
  S -- "delete / forget me / recover" --> G
  D -- "poll every 2 s" --> P
  A -- "hide / delete / settings" --> L1
  U --> L1 --> L2
  L1 --> DB
  L2 --> FS
  G --> L1
  P --> DB
  C --> L1
  D -. "loads images" .-> FS
```

## 3. Upload -> screen sequence

```mermaid
sequenceDiagram
  autonumber
  participant V as Visitor phone
  participant API as api/upload.php
  participant IMG as images.php
  participant DB as MySQL
  participant FS as Disk
  participant TV as Display (polling)

  V->>API: POST name, consent, photos[] (+ cookie, CSRF header)
  API->>API: consent? name? file count? IP rate limit?
  loop each file (no DB locks held)
    API->>IMG: validate type/size/pixels, decode, rotate, resize, re-encode
    IMG-->>API: JPEG bytes + sha256
    API->>FS: write temp file, rename (atomic)
  end
  API->>DB: BEGIN
  API->>DB: create guest + device (or SELECT ... FOR UPDATE on guest)
  API->>DB: count live photos -> room left? INSERT guest_photos (UNIQUE guest+sha256)
  API->>DB: INSERT spotlight + spotlight_photos (new first, then previous N)
  API->>DB: COMMIT
  API-->>V: 200 {uploaded, previous_queued, recovery_code (first time only)} + Set-Cookie
  loop every 2 s
    TV->>DB: spotlights WHERE id > last OR created < 15 s ago
    DB-->>TV: new spotlight(s) with photo URLs
  end
  TV->>TV: queue -> show for N seconds -> next (new photo, then earlier photos, then rotation)
```

## 4. Identifying a returning visitor

```mermaid
flowchart TD
  A[Request arrives] --> B{cookie vps_guest<br/>= 64 hex chars?}
  B -- no --> N[New visitor: ask name + consent]
  B -- yes --> C{sha256 of token<br/>in guest_devices?}
  C -- no --> N
  C -- yes --> R[Returning visitor<br/>name prefilled, consent kept if text unchanged]
  N --> E{has recovery code?}
  E -- yes --> F{id exists and<br/>bcrypt secret matches?<br/>max 5 failures / 15 min} 
  F -- yes --> G[Add this device to the same visitor] --> R
  F -- no --> N
  E -- no --> H[First upload creates visitor + device + code]
```

## 5. Data model

```mermaid
erDiagram
  guests ||--o{ guest_devices : "recognised on"
  guests ||--o{ guest_photos : "uploads"
  guests ||--o{ spotlights : "triggers"
  spotlights ||--o{ spotlight_photos : "plays"
  guest_photos ||--o{ spotlight_photos : "is played in"
  guests {
    int id PK
    varchar display_name
    char consent_version "sha256 of consent text agreed to"
    datetime consent_at
    varchar code_hash "bcrypt of recovery secret"
    int visit_count
    timestamp last_seen_at
  }
  guest_devices {
    int id PK
    int guest_id FK
    char token_hash UK "sha256 of cookie token"
  }
  guest_photos {
    int id PK
    int guest_id FK
    varchar image "uploads/guests/..."
    char sha256 "UK with guest_id (no duplicates)"
    enum status "live | removed (hidden by admin)"
    varchar ip_address
    timestamp created_at "retention clock"
  }
  spotlights {
    bigint id PK "play order"
    int guest_id FK
    bool returning_visitor
    timestamp created_at
  }
  spotlight_photos {
    bigint spotlight_id PK
    int photo_id PK
    smallint position
    bool is_previous
  }
```

Other tables (from the base project): `admins`, `site_settings` (display seconds, retention, consent text, ...), `hero_profile`, `sections`, `slides`, `gallery_*`, `contact_messages`, `visitors` (page-visit counter), `login_attempts` (lockouts, scope admin/user/guest), and the optional registered-user tables `users`, `visitor_photos`. Full column list: [docs/DATA_DICTIONARY.md](docs/DATA_DICTIONARY.md).

## 6. Concurrency design

| Risk | Mechanism |
|---|---|
| Many people upload at once; image processing is slow | Decode/resize **before** the transaction; the transaction only does a handful of inserts (milliseconds). Built-in server test: 12 parallel uploads all succeed and all appear once. |
| Same visitor double-taps / uploads from 2 tabs | `SELECT ... FOR UPDATE` on the visitor row serialises them; the live-photo count is re-checked **inside** the lock (test: 8 parallel uploads, cap 4 -> exactly 4). |
| Same file twice | `UNIQUE (guest_id, sha256)`; duplicate-key error (1062) is caught and reported, the stray file removed. |
| Display reads a half-written file | Write to `.name.part`, then atomic `rename()`. |
| Display misses a spotlight because a lower id commits after a higher id was read | The API also returns spotlights from the last 15 s; the display de-duplicates by id. |
| Queue grows faster than it plays | Display drops repeated "earlier photos" first (cap 30 items) so new photos are never starved. |
| Failure mid-way | Any exception -> rollback + delete the stored files; nothing half-saved. |
| Abuse | Per-file, per-request, per-visitor and per-IP limits; honeypot; CSRF token on every POST. |

## 7. Privacy by design (summary)

Minimal data (name + photo) - explicit versioned consent - EXIF removal - random file names - self-service delete and "forget me" (cascade + file removal) - automatic retention purge - admin takedown - no tracking, no third-party scripts on the display/share pages except Google Fonts on the share page (can be removed) - hashed tokens and codes (a database leak does not reveal cookies or codes).

## 8. Security controls

Prepared statements everywhere - output escaped (`e()`) - CSRF tokens - HttpOnly + SameSite cookies (+ Secure on HTTPS) - content-based upload validation, no PHP execution in `uploads/` - bcrypt for admin, visitor and recovery secrets - login/recovery lockouts - `.htaccess` protection of `config/`, `includes/`, `database/`, `.env`.

## 9. Trade-offs and limitations

* Polling adds up to ~2 s latency and constant small load; fine for events, not for thousands of screens.
* Cookie identity is per browser; clearing it needs the recovery code.
* Instant publishing means a bad photo can be on screen until the admin hides it (no automatic content moderation).
* Local disk storage: one server only; move to object storage to scale out.
