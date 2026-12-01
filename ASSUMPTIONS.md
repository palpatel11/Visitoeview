# ASSUMPTIONS

The brief leaves many gaps. Each one is listed with the option chosen and **why**. Values marked (config) can be changed without code.

## A. Who is a "visitor" and how are they identified?

| # | Gap | Decision | Why / trade-off |
|---|---|---|---|
| A1 | Does a visitor need an account? | **No.** Anyone opening `/share.php` can take part with just a name. | At an event, sign-up kills participation. (An optional registered-visitor feature from an earlier iteration still exists under `/user/`; it is not part of this flow.) |
| A2 | How is a returning visitor identified? | A random 256-bit **cookie token per device**; the database stores only its SHA-256. Plus a **recovery code** (`<id>-<8 chars>`, bcrypt-hashed) shown once, which adds a new device to the same visitor. | Names are not unique ("Rahul") so name matching would show strangers' photos. IP matching fails behind shared Wi-Fi/mobile CGNAT. Face recognition is a serious privacy problem. Email/phone would collect personal data we do not need. |
| A3 | What if cookies are cleared / private mode? | The person is treated as a **new visitor** unless they enter the recovery code. | Honest limitation of any cookie-based approach; the recovery code is the escape hatch. |
| A4 | Several devices for one person? | Up to 10 devices per visitor (oldest dropped). Recovering on a new phone does **not** log out the old one. | Found by testing (see AI_LOG). |
| A5 | Name rules | 1-60 characters, letters (any language, incl. combining marks), digits, space `. ' _ -`; everything else is stripped. **Not unique.** A returning visitor may change the name. | Names are displayed on a public screen, so tags/symbols are removed; Indian-language names must survive. |
| A6 | What counts as a "visit"? | One per browser session when the cookie is recognised (`visit_count`). | Cheap, good enough to say "Welcome back". |

## B. Slideshow behaviour

| # | Gap | Decision | Why |
|---|---|---|---|
| B1 | "Specific duration" | Each photo is shown for **N seconds** (config, default **8**, range 3-60), same for every photo, set by the admin in Settings. | Simple, predictable for the audience; the brief does not say whether duration is per photo or per visitor. |
| B2 | "As soon as the upload completes" | The upload creates a *spotlight* row; the display polls every **2 s**, so a new photo appears **within about 2-3 s** (measured 1.4 s in the test). A photo already being shown finishes its time slot first (fairness) - except if only the general rotation is showing, which is interrupted immediately. | Polling works on every smart-TV browser and cheap shared hosting; WebSockets/SSE are less portable. |
| B3 | Several people upload at once | Spotlights play **first-come-first-served** (by database id). If more than 30 items are queued, repeated "earlier photos" are dropped first so new photos are never starved. | Fair and bounded wait. |
| B4 | Returning visitor's previous photos | After the new photo(s), the visitor's **most recent N** earlier live photos (config, default **5**, max 20) play, labelled "From <name>'s earlier photos". All photos also join the general rotation. | Replaying 100 old photos would hog the screen. |
| B5 | What plays when nobody is uploading? | A shuffled rotation of all live photos; if there are none, an idle screen with the share URL. | Screen is never blank at an event. |
| B6 | Which display device? | Any browser: smart-TV browser, Chromebox, laptop on HDMI. Open `/display.php`, click once for fullscreen. No app. | Lowest setup effort. Needs fetch/ES2017 support (any TV browser from ~2018). |
| B7 | Is the display URL secret? | **No**, it is public and unauthenticated. | Photos are public by consent; adding a login to a TV is painful. |
| B8 | Multiple screens | They all show the same stream, each polling independently. No per-room channels. | Out of scope. |

## C. Privacy and consent

| # | Gap | Decision | Why |
|---|---|---|---|
| C1 | Consent | An explicit **unticked checkbox** with plain-language text before the first upload. Stored with timestamp and a hash of the text (`consent_version`). If the admin edits the text, everyone must agree again. | Photos of people are shown publicly; consent must be informed, specific and provable. |
| C2 | Scope of consent | Photos are shown on the event display; they are not used for anything else, not sold, not analysed. | Purpose limitation. |
| C3 | Photos of other people / children | The visitor confirms everyone shown agreed. No age check is built; the organiser is responsible for policy at the venue. | Cannot be verified technically. |
| C4 | Data minimisation | Only name + photo + IP address (for abuse limits). No email, phone, GPS. | Less data = less risk. |
| C5 | Metadata | Every image is decoded and **re-encoded**, which removes EXIF (GPS, camera, time) after applying the orientation. | Phone photos contain location data. |
| C6 | Right to delete | Visitor can delete one photo or "forget me" (name, devices, all photos and files) at any time, without contacting anyone. | Right to erasure. |
| C7 | Retention | Photos auto-deleted after **30 days** (config, 0 = never) by a daily job + opportunistic purge. Idle visitors with no photos are deleted too. | Storage limitation. |
| C8 | Moderation | Photos are **published immediately** (that is the requirement). Admin can **hide** (kept, not shown) or **delete**. No automatic nudity/violence detection. | Instant display conflicts with pre-approval; automatic detection needs an external AI service. Risk is documented. |
| C9 | Visitor IP | Stored per photo for rate limiting; purged with the photo. | Abuse control. |

## D. Files, limits and concurrency

| # | Gap | Decision (config) | Why |
|---|---|---|---|
| D1 | File types | JPEG, PNG, WEBP, GIF. Checked by **content** (finfo + decode), not by extension. HEIC not supported. | A renamed script must not pass. Browsers usually convert HEIC to JPEG on upload from the picker. |
| D2 | Size limit | **5 MB per file**, **5 files per request**, **25 megapixels**, minimum 50x50 px. | Phones produce 2-4 MB JPEGs; the pixel cap stops "decompression bombs" (a 4 KB PNG that expands to 30 MP was rejected in tests). |
| D3 | Per-visitor and per-IP caps | 30 live photos per visitor; 60 photos per IP per hour (all configurable). | Prevents one person or script filling the screen/disk. |
| D4 | Stored format | Re-encoded **JPEG, max 1920 px**, quality 85, random file name. Animated GIFs become a still frame; transparency becomes white. | Fast to load on a TV, no metadata, no user-controlled file names. |
| D5 | Duplicate uploads | The same image by the same visitor is refused (SHA-256 unique key). | Stops accidental double-taps from flooding the queue. |
| D6 | Simultaneous uploads | Heavy work (decode/resize) happens **before** any database lock; then **one short transaction** per upload. The visitor row is locked (`FOR UPDATE`) so parallel uploads by the same person cannot exceed the cap. Files are written to a temp name and renamed. | Correct under concurrency without slowing other visitors. |
| D7 | Expected scale | Tens of simultaneous uploaders and a few screens. | Single MySQL, polling at 0.5 req/s per screen. |
| D8 | Partial failures | A batch with some bad files saves the good ones and reports each bad one by name. | Better UX than all-or-nothing. |

## E. Platform and operations

| # | Gap | Decision | Why |
|---|---|---|---|
| E1 | Stack | Core PHP + MySQL (kept from the project's earlier iterations, which required core PHP/MySQL/JS/CSS/AJAX, no MVC framework). | Runs on any cheap hosting. |
| E2 | Hosting | HTTPS expected; Apache `.htaccess` rules provided; Nginx needs manual rules. | `Secure` cookies; protects `config/`, `.env`. |
| E3 | Secrets | In `.env` (git-ignored); `.env.example` has placeholders only. | Never commit secrets. |
| E4 | Admin access | Existing admin panel; default `admin/admin` must be changed at first login; 5 failed logins lock the IP for 15 min. | Required by the project owner earlier. |
| E5 | Language / time zone | English UI; Asia/Kolkata (config in `config.php`). | Target users. |
| E6 | Demo content | Sample images are generated placeholders, not real people. | Avoids using anyone's photos. |
| E7 | Accessibility | Labels, keyboard-usable forms, large display text; not audited against WCAG. | Time. |
