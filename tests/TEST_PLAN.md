# Test plan and results

## A. Automated tests (run: `bash tests/run_all.sh`) - results in `tests/RESULTS.txt`

Environment of the recorded run: PHP 8.3, MariaDB 10.11, Node 22; real HTTP server (PHP built-in, 8 workers), real database, GD.

| Suite | File | Checks | Result | Covers |
|---|---|---|---|---|
| Unit | `tests/unit.php` | 29 | **29 pass** | valid/invalid image types, script disguised as JPG, truncated/random bytes, empty file, tiny image, oversize file, 30 MP decompression bomb, downscale to 1920, EXIF orientation applied and EXIF removed, name cleaning incl. Hindi, token/recovery-code generation and verification |
| End-to-end | `tests/integration.php` | 45 | **45 pass** | consent required, name required, CSRF, no orphan data after refused requests; first upload appears on display API (about 90 ms); returning visitor -> `[new, previous]` spotlight flagged returning; duplicate photo; size/type/count limits; mixed good+bad batch; honeypot; XSS in name; recovery on a 2nd device (1st keeps working); recovery brute-force lockout; cannot delete another visitor's photo; delete own photo removes the file; "forget me"; **12 simultaneous visitors** all stored and shown exactly once; **8 parallel uploads by one visitor** never exceed the cap; no temp files left; per-IP rate limit (429) |
| Page smoke | `tests/smoke.php` | 32 | **32 pass** | public site, AJAX slides + contact, admin login, forced password change (default password rejected), every admin page renders without PHP warnings, settings save -> display duration reaches the API, hero edit, registered-visitor register/upload/approve/appear on site, logout and role separation |
| Display logic | `tests/display.test.js` | 7 | **7 pass** | real `display.js` in jsdom: idle screen; photo on screen within 4 s of upload (1.4 s measured); "New photo!" badge; returning visitor sees "Welcome back!" then the earlier photo, in order; each photo shown 3.0 s when `display_seconds=3`; rotation resumes afterwards |
| **Total** | | **113** | **113 pass, 0 fail** | |

Also executed once by hand: `php cron/purge.php` deleted a 40-day-old photo row **and** its file (retention).

## B. Manual test plan (to run on real devices before the demo)

Fill the **Result** column when you run each test (date, device, pass/fail, notes). Nothing below has been run yet.

| ID | Scenario | Steps | Expected | Result |
|---|---|---|---|---|
| M1 | Phone upload end-to-end | Open `/display.php` on a laptop, `/share.php` on a phone (same Wi-Fi), enter name, tick consent, take a photo with the camera | Photo is on the laptop within about 3 s, shown for the configured seconds, name visible | |
| M2 | iPhone HEIC | Pick a photo from the iPhone library | Accepted (converted to JPEG by the browser) or a clear error | |
| M3 | Smart-TV browser | Open `/display.php` on the TV browser, click for fullscreen | Slideshow works, text readable from 3 m, no scrollbars | |
| M4 | Returning visitor | Upload twice from the same phone, then close and reopen the browser | "Welcome back, <name>", no consent/name prompt; earlier photo plays after the new one | |
| M5 | Cleared cookies | Clear site data, open `/share.php`, enter the recovery code | Identity recovered, earlier photos listed | |
| M6 | Two phones at once | Two people upload within the same second | Both photos play, one after the other, none lost | |
| M7 | Large phone photo | Upload a 10-12 MB, 48 MP camera photo | Clear message (too large / too many pixels); small one succeeds | |
| M8 | Privacy | Upload a photo with GPS location, download the stored file and inspect it (e.g. `exiftool`) | No GPS/EXIF data in the stored file | |
| M9 | Delete / forget me | Delete one photo, then "Delete my name and all my photos" | Photo disappears from the screen rotation; second action empties the visitor | |
| M10 | Admin takedown | Admin > Live Display Photos > Hide, then Delete | Photo stops playing within the next poll cycle | |
| M11 | Change settings | Admin > Settings: seconds per photo = 5, previous photos = 2, edit consent text | Display uses 5 s; new consent text must be accepted again by returning visitors | |
| M12 | Network drop | Disconnect the TV from Wi-Fi for 20 s | "Reconnecting..." badge, slideshow continues from memory, resumes polling | |
| M13 | Apache protection | On the deployed server open `/config/config.php`, `/.env`, `/database/visitor_photo_slideshow.sql`, `/uploads/x.php` | 403/404, never source or execution | |
| M14 | HTTPS cookie | On the deployed HTTPS site inspect cookie `vps_guest` | `HttpOnly`, `Secure`, `SameSite=Lax` | |
| M15 | Retention cron | Schedule `cron/purge.php`; set retention to 1 day and age a photo | Photo and file removed | |

## C. Not covered
Load beyond tens of concurrent uploaders, real-world network latency, automatic content moderation, screen-reader/WCAG audit, Nginx configuration.
