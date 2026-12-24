# GlucoRelayEndpoint

The backend and dashboard for [GlucoRelay](../GlucoRelay) — receives glucose readings
posted by the GlucoRelay Android app, stores them per-device/per-user, and shows
them on a small React dashboard you log into.

- **PHP + MySQL (MariaDB locally)** REST API
- **Vite + React (JavaScript)** dashboard — public registration with email
  verification, forgotten-password reset, self-service account management, an
  admin user-management page, a devices/API-key manager, and a readings table
  + trend chart
- Multi-user from the start (every reading is tied to a device, every device
  to a user) — see "Accounts" below for registration, verification, reset, and
  the admin role

## How the different kinds of auth fit together

This API has **two separate authentication schemes** across three clients (the
MCP client reuses the device API key rather than needing a third scheme):

| Client | Scheme | Why |
|---|---|---|
| GlucoRelay Android app | Per-device Bearer **API key** (`api/glucose-readings.php`) | Long-lived, generated once per install from the Devices page, easy to revoke per-device without affecting your own login |
| This dashboard (you) | **JWT** (`api/auth/login.php`, 30-day expiry) | Normal username/password session for a human |
| An MCP client/agent | The same per-device **API key**, read-only (`api/mcp.php`) | Reuses the device's own key rather than minting a third credential type — see "MCP endpoint" below |

A device's API key can't do anything a JWT can — it can only POST readings
(`api/glucose-readings.php`) and read back that one device's own readings
read-only via MCP (`api/mcp.php`, see below). It can never read another
device's data, and it can never write anything via MCP. Everything else
(account management, device management, the dashboard's own readings view)
always requires your JWT.

A JWT also carries a **role** claim (`admin` or `user`), but it's informational
only client-side (it just drives whether the Admin nav link shows up) - every
admin endpoint re-checks the role against the database on each request, so a
token issued before a demotion can't keep using admin endpoints until it expires.

## Project status

- [x] Schema: `gr_users`, `gr_devices`, `gr_readings` (prefix `gr_`, see
      [db/schema.sql](db/schema.sql)), idempotent on `(device_id, client_reading_id)`
      so a retried upload from GlucoRelay never double-inserts
- [x] `POST /api/glucose-readings.php` — matches GlucoRelay's
      [docs/DESIGN.md §7](../GlucoRelay/docs/DESIGN.md#7-rest-contract-sketch-for-the-backend-project-to-adapt)
      payload contract exactly (snake_case JSON fields)
- [x] JWT login, device management (create/list/delete, API key generation)
- [x] Self-service account management: change display name/email, change
      password (current-password verification required) — see "Accounts" below
- [x] Dashboard: trend chart (Recharts, 4–10 mmol/L reference band) + a plain
      readings table as the always-available non-chart view
- [x] A 4-step time-range slider (24h/7d/1 month/3 months, 7 days default) driving
      both the stats tiles and the chart, with longer ranges downsampled into
      averaged time buckets server-side - see "Dashboard time ranges" below
- [x] The readings table pages one calendar day (UTC) at a time instead of
      showing a fixed recent-N list - see "Readings table paging" below
- [x] Shared branding with the GlucoRelay Android app: the dashboard favicon and
      header logo reuse its launcher icon (`public/favicon.svg`)
- [x] Trend classification (`api/trend.php`): since GlucoRelay/CamAPS FX has no
      reliable trend-arrow source, trend is computed server-side on every write
      from the rate of change vs. the device's previous reading
- [x] Read-only MCP endpoint (`api/mcp.php`) — see "MCP endpoint" below
- [x] Public registration with email verification (`api/auth/register.php`,
      `verify-email.php`) — an account can't log in until its link is clicked
- [x] Self-service password reset (`forgot-password.php`, `reset-password.php`)
      and an admin-triggered equivalent, both via emailed single-use tokens
      (`gr_user_tokens` - hashed, expiring, see "Accounts" below)
- [x] Admin role (`gr_users.role`) + user-management page: list accounts,
      promote/demote, trigger a password reset email - see "Accounts" below
- [x] SMTP email (PHPMailer, `api/mailer.php`), configured from
      `api/.config.json`'s `smtp` key
- [x] Marketing/landing content on the login page: headline, feature list, and
      a live demo chart + stats panel built from bundled sample data - see
      "Login page" below
- [x] Verified end-to-end against the real GlucoRelay Android app over
      `adb reverse` — see "Local verification" below for exactly how
- [ ] Deployed anywhere — this has only run locally against Laragon so far

## Requirements

- Laragon (Apache + MariaDB + PHP 8.3), already configured with its document
  root pointed at this folder — see [CLAUDE.md](CLAUDE.md) if that ever needs
  redoing on a different machine
- Node.js + npm for the Vite/React frontend
- Composer, for the two PHP dependencies (`firebase/php-jwt`, `phpmailer/phpmailer`)
  — see [CLAUDE.md](CLAUDE.md) for the invocation path, since it isn't on PATH here
- An SMTP account to send verification/reset emails from (see "Accounts" below)

## Getting set up from scratch

1. **Database**: create a database, apply the schema, grant your DB user access:
   ```sql
   CREATE DATABASE glucorelay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   -- then: mariadb ... glucorelay < db/schema.sql
   ```
2. **Backend config**: copy `api/.config.example.json` to `api/.config.json`
   and fill in your DB credentials, a long random `jwt_secret`
   (`php -r "echo bin2hex(random_bytes(32));"` is a good way to generate one),
   your `smtp` credentials (see the DreamHost settings in "Accounts" below),
   and `app_base_url` (the dashboard's own URL - used to build the links inside
   verification/reset emails, e.g. `http://localhost:5173` locally).
3. **PHP dependencies**: `composer install` inside `api/` (installs
   `firebase/php-jwt` and `phpmailer/phpmailer`).
4. **Apache**: make sure `.htaccess` is actually being read (`AllowOverride All`
   on the document root — see the "Authorization header" gotcha below; without
   this, every Bearer-token request fails with 401 regardless of credentials).
5. **Seed your first account**: `php db/seed.php` — creates one user and prints
   a generated password **once**. After that, use the dashboard's own **Account**
   page to change your name, email, or password — see "Accounts" below.
6. **Frontend**: `npm install`, then `npm run dev` for local development (Vite's
   dev server; the API itself is served by Laragon separately, not by Vite).
7. Visit the Vite dev URL, log in, go to **Devices**, create one, and copy its
   API key into the GlucoRelay Android app's Settings screen along with the
   Endpoint URL (`http://<this-server>/api/glucose-readings.php`).

**Upgrading an existing database** (one created before multi-user support
existed): run `php db/migrate-multiuser.php` once. It adds `gr_users.role`,
`gr_users.email_verified_at`, and the `gr_user_tokens` table via
`information_schema` checks (portable across MySQL/MariaDB, unlike
`ADD COLUMN IF NOT EXISTS`), marks existing accounts as already verified so
nobody already using the install gets locked out, and promotes the
earliest-created user to admin if no admin exists yet. Safe to re-run.

## Accounts

Public registration is open (`api/auth/register.php`) - the schema was always
multi-user-ready (`gr_users` → `gr_devices` → `gr_readings`), so this is a page,
not a redesign. New accounts are unverified until their emailed link is
clicked, and `login.php` rejects sign-in until then. The very first account on
a fresh install is still created with `db/seed.php`, same as before.

Once signed in, use the **Account** page to:

- Change your display name and/or email (`api/auth/update-profile.php`) — the
  dashboard re-issues a fresh JWT immediately so the header updates without a
  re-login, since your old token's embedded name/email claims are now stale.
- Change your password (`api/auth/change-password.php`) — requires your current
  password, enforces a minimum length, and is verified with `password_verify`/
  `password_hash` (bcrypt via PHP's `PASSWORD_DEFAULT`), never compared or
  stored in plain text.

**Forgotten your password?** The **Forgot password** link on the login page
(`api/auth/forgot-password.php`) emails a reset link regardless of whether the
address exists - the response is identical either way, so this endpoint can't
be used to enumerate registered accounts. The link
(`api/auth/reset-password.php`) is a single-use token that expires in 1 hour.

**Email verification and password reset both run on the same mechanism**
(`api/tokens.php`, `gr_user_tokens`): a random 32-byte token is emailed, only
its SHA-256 hash is stored, and it's marked used on first successful consume -
a leaked database row alone can't be replayed to verify an email or take over
a password.

**SMTP**: configured from `api/.config.json`'s `smtp` key (DreamHost example):

```json
"smtp": {
    "host": "smtp.dreamhost.com",
    "port": 587,
    "username": "your-email@yourdomain.com",
    "password": "your-email-account-password",
    "from_email": "your-email@yourdomain.com",
    "from_name": "GlucoRelay"
}
```

Uses STARTTLS on port 587 with standard SMTP AUTH (DreamHost's "Normal
Password" authentication, not OAuth) - see `api/mailer.php`.

### Admin

The first account on an install (or whichever one `db/migrate-multiuser.php`
promoted) has `role = 'admin'` and sees an **Admin** nav link to
`/admin/users` (`api/admin/users/list.php`, `set-role.php`,
`send-password-reset.php`), where they can:

- See every account: email, name, role, verified status, created date.
- Promote/demote the `admin`/`user` role. Demoting the *only* remaining admin
  is rejected server-side (`set-role.php`) - the system can never end up with
  zero admins by accident.
- Trigger a password reset email for any user, without needing their current
  password - reuses the exact same token/email mechanism as the self-service
  "forgot password" flow above.

If you ever lock yourself out with no other admin to help and no working SMTP,
update `password_hash` directly in the database
(`php -r "echo password_hash('newpass', PASSWORD_DEFAULT);"`) or re-run
`db/seed.php` against a cleared table.

## Login page

Since registration is public, `/login` doubles as the product's landing page -
a signed-out visitor sees what GlucoRelay does, not just a bare form.

- **Marketing copy**: headline, subhead, and a four-item feature list, plus a
  **Create a free account** button straight to `/register`.
- **Live demo panel** (`src/components/ProductPreview.jsx`): renders the real
  `GlucoseChart` and `StatsSummary` components - the same ones the actual
  dashboard uses - against a small bundled sample dataset
  (`src/data/demoReadings.js`, a genuine 5-hour slice of local dummy data with
  its stats computed by the same `gr_compute_reading_stats()` the backend
  uses). Deliberately not a static screenshot: it can't go stale if the
  dashboard's own styling changes, and it matches light/dark theme
  automatically. Labelled "Sample data" so it's never mistaken for a live feed.
- **Medical disclaimer**: a one-line reminder ("observational data only, not a
  certified medical device") sits under the demo panel - the full disclaimer
  and licence are on the **About** page, but that's behind sign-in, so the
  short form needed to exist somewhere a visitor can actually see it.
- **Layout**: two columns on screens ≥900px (marketing left, sign-in form
  right), stacking to a single column below that - plain CSS Grid/Flexbox via
  existing design tokens, no new breakpoints beyond that one.

## Dashboard time ranges

The stats tiles and trend chart share a 4-step slider (`TimeRangeSlider.jsx`): 24
hours, 7 days (the default), 1 month, 3 months. Both
`api/readings/stats.php` and `api/readings/list.php` take the same `hours`
parameter, so the two stay in sync off one piece of state.

`api/readings/list.php` downsamples longer ranges into averaged time buckets
rather than sending every raw reading - a 3-month window at a 5-minute cadence
is ~26,000 points, too much to transfer and unreadable as a trend line. Bucket
size scales with the requested range:

| Range | Bucket size |
|---|---|
| 24 hours | none (raw readings) |
| 7 days | 15 minutes |
| 1 month | 2 hours |
| 3 months | 6 hours |

Bucketing follows the same unit-consistency rule as `gr_compute_reading_stats()`:
it uses whichever unit the most recent reading is in and drops any row in a
different unit, rather than averaging mmol/L together with mg/dL.

The readings table is unaffected by the slider - it's an audit/detail log, not
a lookback-window view (see "Readings table paging" below for how it scopes
itself instead).

## Readings table paging

The readings table pages one calendar day (UTC) at a time via `DayPager.jsx`,
rather than showing a fixed recent-N list - a flat list would grow unbounded
as readings accumulate over weeks/months. Prev/Next step one day at a time;
Next is disabled once you're back on today, since there's nothing to page
forward into.

`api/readings/list.php` gained a third mode for this: `?day=YYYY-MM-DD`
returns every raw reading between that UTC day's midnight and the next,
unmodified and untouched by the bucketing above - it's always the real
individual readings, trend and device included, same as the table always
showed. The label shows "Today"/"Yesterday" for the two most recent days and
a short date (e.g. "Sat 20 Dec") further back; a day with no data just shows
the existing "No readings yet" empty state.

## MCP endpoint

`api/mcp.php` is a read-only [Model Context Protocol](https://modelcontextprotocol.io)
server, so an MCP-aware agent (Claude Code, Claude Desktop, etc.) can query your
own glucose data directly instead of you copy-pasting numbers into a chat.

- **Transport**: MCP's Streamable HTTP — JSON-RPC 2.0 POSTed to this one URL,
  with a synchronous JSON response per request. No SSE/streaming, since every
  tool call here is a fast DB read, not a long-running operation.
- **Auth**: the same per-device Bearer API key the GlucoRelay Android app
  already uses — no separate credential to generate or revoke. It's scoped
  exactly the way the write endpoint is scoped: a key only ever sees the one
  device it belongs to, and there is no write capability anywhere in this
  file — every tool runs a `SELECT`, full stop.
- **Tools**:
  | Tool | Arguments | Returns |
  |---|---|---|
  | `list_readings` | `limit` (default 100, max 1000), `since` (ISO-8601 UTC, default 24h ago) | Matching readings, most recent first |
  | `latest_reading` | none | The single most recent reading |
  | `reading_stats` | `hours` (default 24), `range_low`/`range_high` (default 4.0/10.0) | Count, average, min, max, time-in-range % |

**Connecting a client**: point it at `http://localhost/api/mcp.php` locally (or
`https://glucose.simonrundell.com/api/mcp.php` once deployed) with header
`Authorization: Bearer <device API key>` — the same key already sitting in
GlucoRelay's Settings screen. For example, with the Claude Code CLI:

```
claude mcp add --transport http glucorelay http://localhost/api/mcp.php \
  --header "Authorization: Bearer <device API key>"
```

Like every other Bearer-token endpoint here, this is subject to the
Authorization-header gotcha below — if every call 401s with "Missing
Authorization header" despite a correct key, check `.htaccess` first.

## A gotcha worth knowing about: the Authorization header

Apache/mod_php does **not** pass the `Authorization` header through to PHP by
default — `$_SERVER['HTTP_AUTHORIZATION']` is simply empty, which silently
breaks every Bearer-token endpoint (JWT login *and* the device API key) with a
generic 401, even when the token/key is completely correct. This is fixed two
ways, belt-and-braces:

- `.htaccess` rewrites the header through explicitly (the primary fix — this is
  the standard portable fix, and will also be needed on DreamHost, not just
  Laragon).
- `api/db.php`'s `gr_authorization_header()` falls back to PHP's
  `getallheaders()` if the rewritten header still isn't present, for
  environments where the `.htaccess` rule hasn't taken effect yet.

If you ever see "Missing Authorization header" errors with a token/key you're
sure is correct, check that `.htaccess` is actually enabled
(`AllowOverride All`) before suspecting the JWT/API-key logic itself — this bit
us once already during local verification.

## Deploying to a live host

The frontend and backend deploy separately, but both need to land on the same
document root on the live host (e.g. `glucose.simonrundell.com`), because the
dashboard's default API base URL is the relative `/api` (see
`src/api/client.js`) — it assumes same-origin hosting:

1. **Build the frontend**: `npm run build` produces `dist/`. Upload *the
   contents of* `dist/` (not the folder itself) to the document root.
   - **`.htaccess` lives in `public/.htaccess`, not the project root** -
     Vite only copies files from `public/` into `dist/` during build. A root-level
     `.htaccess` works fine locally (Laragon serves the whole project folder
     directly, no build step involved) but silently never reaches a real deploy,
     which is exactly what happened the first time: hard refreshes 404'd and
     every JWT-protected endpoint 401'd, because the SPA-fallback and
     Authorization-header rewrite rules were both simply absent on the live
     server.
2. **Upload the backend**: copy `api/` and `db/` to the same document root.
   `api/.config.json` and `api/vendor/` are both gitignored (secrets and a
   dependency folder respectively), so a git-based deploy won't bring them
   along - create `.config.json` from `.config.example.json` directly on the
   host, and run `composer install` there (or upload `vendor/` wholesale if the
   host doesn't give you Composer).
3. **Set the live DB host correctly.** The local `.config.json` uses
   `"host": "127.0.0.1"`, which is correct for Laragon (PHP and MySQL on the
   same machine) but almost certainly wrong on shared hosting - DreamHost, for
   example, gives you a separate MySQL hostname (shown in its panel when you
   create the database) rather than running MySQL on the web server itself. A
   wrong host here throws an uncaught `PDOException` on literally every
   request that touches the database, which surfaces as a bare, bodyless
   `500 Internal Server Error` - exactly what the first deploy attempt hit.
4. **Confirm the PHP version is 8.0+** (`firebase/php-jwt` requires it) - check
   the host's panel if anything JWT-related fatals with no useful error body.
5. **Fill in `smtp` and `app_base_url`** in the live `.config.json` (see
   "Accounts" above) - without real SMTP credentials, registration still
   creates the account but the verification email fails to send (a clear
   500, not a silent failure), and password reset emails never arrive.
6. **If upgrading an existing live database**, run
   `php db/migrate-multiuser.php` on the host once (see "Getting set up from
   scratch" above) before relying on login/registration - it adds the
   columns and table this version needs and is safe to re-run.

If the dashboard and the API ever need to live on different domains, set
`VITE_API_BASE_URL` at build time (see `.env.development` for the local
equivalent) and add the dashboard's real domain to the CORS origin check in
`api/cors.php`, which currently only reflects `localhost`/`127.0.0.1`.

## Local verification (what "done" looked like)

This was tested against the real, already-built GlucoRelay Android app, not just
curl:

1. Logged into the dashboard, created a device, got a real API key.
2. Set that key + `http://localhost/api/glucose-readings.php` as the Endpoint URL
   in GlucoRelay's Settings screen on the phone.
3. Bridged the USB-connected phone to the PC's Laragon server with
   `adb reverse tcp:80 tcp:80` (a real physical device can't reach the PC's
   `localhost` over WiFi the way an emulator can — this makes the phone's own
   `localhost:80` forward to the PC's).
4. Triggered a reading (GlucoRelay's own "send test reading" diagnostic button,
   or waited for a real CamAPS FX update) and confirmed it landed in
   `gr_readings` and rendered correctly in the dashboard's table and chart.
5. Separately verified the full account-management round trip via curl (wrong
   current password rejected, correct change accepted, login with the new
   password succeeds, login with the old password is rejected) and the profile
   update live in the browser (header name updates immediately on save).
6. Verified the full multi-user flow against real SMTP: registered a real
   account through the dashboard UI, confirmed login is rejected until
   verified, sent and received a real verification email, confirmed an
   admin-triggered password reset email actually lands in the inbox, and
   confirmed the last-remaining-admin demotion guard rejects the request
   server-side.

## Project structure

```
api/
├── .config.json               DB creds, JWT secret, SMTP creds, app_base_url (gitignored)
├── cors.php                    Shared CORS handler, included first by every endpoint
├── db.php                      PDO connection + config loader + Authorization header helper
├── jwt.php                      Issue/verify JWT, gr_require_admin() (re-checks role against the DB)
├── trend.php                    Server-side trend classification, shared by the write endpoint + backfill script
├── stats.php                    Shared summary-stats calculation, used by mcp.php and readings/stats.php
├── tokens.php                   Create/consume single-use email-verification & password-reset tokens
├── mailer.php                   PHPMailer wrapper (gr_send_email), configured from .config.json's smtp key
├── glucose-readings.php        Write endpoint - device API key auth (GlucoRelay posts here)
├── mcp.php                      Read-only MCP endpoint - same device API key, see "MCP endpoint" above
├── auth/
│   ├── login.php                 Dashboard login - issues a JWT, rejects unverified accounts
│   ├── register.php              Public signup - creates an unverified account, emails a verify link
│   ├── verify-email.php          Consumes a verify_email token
│   ├── forgot-password.php       Public - always generic response, emails a reset link if the account exists
│   ├── reset-password.php        Consumes a reset_password token, sets a new password
│   ├── update-profile.php        Change name/email - JWT-protected, re-issues JWT
│   └── change-password.php       Change password - JWT-protected, verifies current password
├── admin/users/
│   ├── list.php                   List every account - admin-only
│   ├── set-role.php               Promote/demote admin/user - refuses to demote the last admin
│   └── send-password-reset.php    Admin-triggered reset email for any user
├── devices/                     Create/list/delete devices (JWT-protected)
└── readings/
    ├── list.php                  Read endpoint for the dashboard (JWT-protected)
    └── stats.php                 Summary stats across all of the user's devices (JWT-protected)
db/
├── schema.sql
├── seed.php                     One-off: creates the initial user account
├── seed-dummy-readings.php      One-off: generates ~24h of synthetic readings for local dev
├── backfill-trend.php           One-off: computes trend for existing readings that don't have one
└── migrate-multiuser.php        One-off: upgrades a pre-multi-user database (see "Getting set up" above)
public/
├── favicon.svg                  Shared branding with the GlucoRelay Android app's launcher icon
└── CC_BY_NC_SA.png               Licence badge, shown on the About page
src/
├── api/client.js                Axios instance, attaches the JWT, clears it on 401
├── context/AuthContext.jsx      Login state (incl. role claim), backed by localStorage
├── data/demoReadings.js         Bundled sample readings + stats for the login page's demo panel
├── components/                  Shared UI: layout, table, chart, stats, time-range slider, day
│                                  pager, eye-toggle, route guards (protected + admin),
│                                  ProductPreview (login page's live demo)
└── pages/                        Login, Register, VerifyEmail, ForgotPassword, ResetPassword, Dashboard,
                                   Devices, Account, About, AdminUsers
```

## Security notes

- The device-write endpoint, the read-only MCP endpoint, and the user-read/JWT
  endpoints are fully separate code paths. A leaked device API key can post
  fake readings for that one device and read that one device's own readings
  back via MCP - it can never read or write anything belonging to another
  device, and it can never write anything via MCP (every tool there runs a
  `SELECT` only).
- Device ownership is always re-checked server-side (`WHERE ... AND user_id =
  :user_id`) before any update/delete - a device id alone is never trusted.
- Password changes require the current password (verified server-side) before
  a new one is accepted, and profile/password endpoints are both JWT-protected
  and scoped to the authenticated user's own row only.
- Device API keys are 5 characters so they can be typed on a watch (capitals
  and digits without 0/O/1/I/L, either case accepted; about 29 million
  combinations). There is no rate limiting, so a key could be found by
  automated guessing, allowing its readings to be read or added to. This is an
  accepted trade-off. Keys issued before this change are longer and still work.
- The API key is stored in plaintext in the database (not hashed) and is
  viewable again from the Devices page at any time. That's a reasonable
  trade-off for a personal-scale app with a small number of trusted devices; if
  this ever needs to serve untrusted multi-tenant use, hashing stored API keys
  (like password storage) would be the next hardening step.
- **Known accepted trade-off**: the dashboard's JWT is stored in `localStorage`,
  which is readable by any JS that runs on the page (XSS risk) rather than an
  httpOnly cookie (which trades that for CSRF exposure and more complex CORS
  config). `react-doctor` flags this; it's left as-is deliberately for this
  project's scale rather than reworking auth to cookies - revisit if that
  changes.
- CORS (`api/cors.php`) only reflects `localhost`/`127.0.0.1` origins. Same-origin
  production requests don't need this at all; if the dashboard and API ever end
  up on different domains in production, this will need the real domain added.
- Verification/reset tokens (`gr_user_tokens`) are random 32-byte values, only
  ever stored as a SHA-256 hash, single-use (marked `used_at` on consume), and
  expire (24h for email verification, 1h for password reset) - a database leak
  alone can't be replayed to verify an email or take over a password.
- `forgot-password.php` always returns the same generic response whether or
  not the email exists, so it can't be used to enumerate registered accounts.
- Admin status is re-checked against the database on every admin-gated
  endpoint (`gr_require_admin()`), not trusted from the JWT's `role` claim -
  a token issued before a demotion can't keep acting as admin until it expires.
- Demoting the only remaining admin is rejected server-side
  (`admin/users/set-role.php`) - the system can't be left with zero admins.

## Licence

Released under **Creative Commons Attribution-NonCommercial-ShareAlike 4.0
International (CC BY-NC-SA 4.0)** — see [LICENSE.md](LICENSE.md).
