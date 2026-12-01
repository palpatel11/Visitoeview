# AI_LOG

> **Read before submitting:** this log was drafted from the real conversation with the AI assistant (Claude, with a code-execution sandbox: PHP 8.3, MariaDB 10.11, Node 22). Quotes are from the actual prompts. Check every entry against what *you* did, add your own prompts/screenshots and your own reflections where marked, and be ready to explain each decision in the demo.

## Tools
Claude (chat + sandbox for running code and tests). No other AI tool was used. Everything the AI wrote was run, linted or tested before being kept (earlier iterations: syntax check only; this iteration: full automated tests against a real database).

## Part 1 - Key prompts and interactions (8)

| # | Prompt / interaction | What the AI did | Decisions and checks (made by the AI unless it says *you*) | Outcome |
|---|---|---|---|---|
| 1 | _"you are expert in web development ... create visitor photo slideshow website ... core php and mysql with javascript, css, ajax but not an mvc framework ... admin can update each section ... default username password admin and password must be change after first login ... person photo at top of page and gallery section"_ | Proposed a structure (one PHP file per page, shared `includes/`), wrote the SQL schema, public page, admin CMS and the forced password change | "No framework" came from *your* prompt; the AI chose PDO prepared statements + CSRF tokens + bcrypt | Base website + admin panel. |
| 2 | _"add visitor role so visitor can add their photo and add login register button"_ | Added `users` / `visitor_photos`, register/login/dashboard, **admin approval** before photos go public, Login/Register buttons | AI decision: moderation defaults to ON (photos of strangers on a public site) with a setting to turn it off. *You* may confirm or change this | Optional registered-visitor feature. |
| 3 | _"in this add suitable content so i can understand and explain this project"_ | Generated sample images (placeholders), demo text, `PROJECT_EXPLANATION.md` with viva Q&A | AI decision: generated placeholder art instead of real people's photos | Demo content + explanation guide. |
| 4 | The **Assignment 1 brief** (name + photos -> instant slideshow, returning visitors, privacy/consent, validation, concurrency, required repo files) | Re-scoped the project: new "guest" flow (`share.php`, `display.php`), listed the decisions it had to make, then built them | AI decisions (please review and be ready to defend them): keep PHP/MySQL (consistent with your earlier core-PHP requirement), **no accounts** for the event flow, and privacy as a design feature (consent, EXIF removal, delete, retention). Each choice is in ASSUMPTIONS.md | Core of this submission. |
| 5 | AI-initiated design step: identification options | Compared name matching, IP, face recognition, email, cookie, recovery code | AI decision: rejected face recognition/IP/name (privacy, collisions, shared Wi-Fi); chose **cookie token + recovery code** | See ASSUMPTIONS A2. |
| 6 | AI-initiated design step: concurrency | Proposed "validate and re-encode first, then one short transaction", row lock per visitor, atomic rename, ordered spotlights | AI added tests that start 12 parallel visitors and 8 parallel uploads by one visitor to prove it | Both tests pass (ARCHITECTURE section 6). |
| 7 | AI-initiated verification step | Installed MariaDB in the sandbox and wrote unit, end-to-end, smoke and jsdom tests, then ran them | This is where most bugs below were found. AI decision: **tests run against a real database**, not mocks | 113 checks pass (`tests/RESULTS.txt`). |
| 8 | _"Continue"_ (twice) | Continued the plan: UI, display screen, admin moderation, docs | The brief's checklist (diagram, tests, assumptions, AI log) was used to decide what to write next. *You* should review each file | Complete repo. |

_[Add your own prompts here, e.g. follow-up questions you asked while learning the code.]_

## Part 2 - Cases where the AI was wrong

| # | What the AI got wrong | How it was noticed | How it was fixed | Lesson |
|---|---|---|---|---|
| 1 | **Single cookie token per visitor.** Recovering on a second phone overwrote the stored token, silently logging out the first phone. | An **integration test** failed in an unrelated place (the first browser suddenly was "not known"); tracing it showed the recovery action replaced `guests.token_hash`. | New table `guest_devices` (many tokens per visitor), test "recovering on a 2nd device does NOT log out the 1st device". | Identity needs a 1-to-many design from the start; a failing test far from the cause is still a signal. |
| 2 | **Name filter removed Devanagari letters.** Regex allowed `\p{L}` and `\p{N}` only, so "आरव शर्मा" lost its vowel signs and became unreadable. | **Unit test** with Hindi and "Zoë Müller" names. | Allow combining marks `\p{M}`. | Test with the real users' languages (Gujarati/Hindi), not just ASCII. |
| 3 | **Pixel limit default of 40 MP was inconsistent with PHP's 128 MB memory.** A 4 KB PNG that expands to 30 MP was accepted and would need about 150 MB to decode. | **Unit test** "decompression bomb" failed (expected rejection). | Default lowered to 25 MP; code also checks estimated memory before decoding. | Limits must be chosen together with the resource they protect. |
| 4 | **Display screen fell back to the idle message** after the last new photo although photos existed. The rotation list had been fetched while the system was empty and refreshed only every 60 s. | **jsdom test** running the real `display.js` ("rotation resumes, not stuck on idle"). | New photos join the rotation immediately; the list is re-fetched whenever it is empty. | UI logic that "looks right" needs an executable test; this bug would only appear live. |
| 5 | **Admin menu badge never appeared** (`$f === 'messages'` compared with keys like `'messages.php'`). | **Self-review** while adding a second badge, before any test existed. | Compare with `'messages.php'`. | Re-read generated code when touching it again. |
| 6 | **Admin gallery filter returned all photos** (`WHERE ? IS NULL` with a null parameter is always true) while labelled "uncategorised". | Self-review of the generated query. | Separate queries for "all" and "category". | Parameterised SQL is safe but not automatically correct. |
| 7 | **DOM id collision in the admin moderation page** - guest cards and photo rows both used `row-<id>`, so deleting photo 3 would also remove guest card 3 from the page. | Self-review of the new page before running it. | Distinct ids `row-g<id>` / `row-p<id>` plus `data-row`. | Shared generic JS needs unambiguous ids. |
| 8 | **Shell brace expansion**: `mkdir -p uploads/{hero,slides}` ran in a shell without brace expansion and created a folder literally named `{hero,slides,...}`. | `touch` errors in the command output. | Removed it, created the folders with a loop. | Read tool output; do not assume success. |
| 9 | **Lightbox opened for avatar images** (selector `.grid img` matched the small avatars on visitor cards). | Self-review after adding the visitor wall. | Selector `.grid img[data-full]`. | Selectors that worked before can break when markup grows. |

### Mistakes in my own tests (also AI-written)
* A helper returned spotlights from the last 15 s on purpose (overlap window for out-of-order commits); two tests counted them as duplicates. Tests now filter by id.
* The rate-limit test shared a database with earlier tests, so its quota was already used; it now has its own database.
* One test asserted "direct access to `config.php` is blocked" but could never fail (PHP's built-in server ignores `.htaccess`). It was deleted and moved to the manual test plan instead of being kept as a fake pass.

## Part 3 - What the AI could **not** do (my responsibility)
* Real phone / smart-TV testing, real deployment and URL: see `tests/TEST_PLAN.md` (manual part, results still to be filled in).
* Legal advice: the consent text and 30-day retention are sensible defaults, not legal advice for any specific country or venue.
* Automatic moderation of inappropriate photos is **not** implemented (documented limitation).
