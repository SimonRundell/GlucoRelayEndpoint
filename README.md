# GlucoRelayEndpoint

The backend and dashboard for [GlucoRelay](../GlucoRelay) — receives glucose readings
posted by the GlucoRelay Android app, stores them per-device/per-user, and shows
them on a small React dashboard you log into.

- **PHP + MySQL (MariaDB locally)** REST API
- **Vite + React (JavaScript)** dashboard — login, self-service account
  management, a devices/API-key manager, and a readings table + trend chart
- Built multi-user-ready from the start (every reading is tied to a device, every
  device to a user) even though V1 only has one seeded account

## How the two kinds of auth fit together

This API has **two separate authentication schemes** for two separate clients:

| Client | Scheme | Why |
|---|---|---|
| GlucoRelay Android app | Per-device Bearer **API key** (`api/glucose-readings.php`) | Long-lived, generated once per install from the Devices page, easy to revoke per-device without affecting your own login |
| This dashboard (you) | **JWT** (`api/auth/login.php`, 30-day expiry) | Normal username/password session for a human |

A device's API key is *not* a JWT and can't read any data — it can only POST
readings. Reading data back out always requires your JWT.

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
- [x] Shared branding with the GlucoRelay Android app: the dashboard favicon and
      header logo reuse its launcher icon (`public/favicon.svg`)
- [x] Verified end-to-end against the real GlucoRelay Android app over
      `adb reverse` — see "Local verification" below for exactly how
- [ ] Public signup — deliberately not built yet (see "Accounts" below)
- [ ] Deployed anywhere — this has only run locally against Laragon so far

## Requirements

- Laragon (Apache + MariaDB + PHP 8.3), already configured with its document
  root pointed at this folder — see [CLAUDE.md](CLAUDE.md) if that ever needs
  redoing on a different machine
- Node.js + npm for the Vite/React frontend
- Composer, for the one PHP dependency (`firebase/php-jwt`) — see
  [CLAUDE.md](CLAUDE.md) for the invocation path, since it isn't on PATH here

## Getting set up from scratch

1. **Database**: create a database, apply the schema, grant your DB user access:
   ```sql
   CREATE DATABASE glucorelay CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   -- then: mariadb ... glucorelay < db/schema.sql
   ```
2. **Backend config**: copy `api/.config.example.json` to `api/.config.json`
   and fill in your DB credentials and a long random `jwt_secret`
   (`php -r "echo bin2hex(random_bytes(32));"` is a good way to generate one).
3. **PHP dependency**: `composer install` inside `api/` (installs `firebase/php-jwt`).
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

## Accounts

There's no public signup page on purpose — this is a personal health app and the
schema is already multi-user-ready (`gr_users` → `gr_devices` → `gr_readings`),
so adding registration later is a new page, not a redesign. The very first
account is created with `db/seed.php` (see above); after that, sign in and use
the **Account** page to:

- Change your display name and/or email (`api/auth/update-profile.php`) — the
  dashboard re-issues a fresh JWT immediately so the header updates without a
  re-login, since your old token's embedded name/email claims are now stale.
- Change your password (`api/auth/change-password.php`) — requires your current
  password, enforces a minimum length, and is verified with `password_verify`/
  `password_hash` (bcrypt via PHP's `PASSWORD_DEFAULT`), never compared or
  stored in plain text.

There's still no self-service password-*reset* flow (no "forgotten password"
email) — if you ever lock yourself out, update `password_hash` directly in the
database (`php -r "echo password_hash('newpass', PASSWORD_DEFAULT);"`) or re-run
`db/seed.php` against a cleared table.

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

## Project structure

```
api/
├── .config.json               DB creds + JWT secret (gitignored)
├── cors.php                    Shared CORS handler, included first by every endpoint
├── db.php                      PDO connection + config loader + Authorization header helper
├── jwt.php                      Issue/verify JWT
├── glucose-readings.php        Write endpoint - device API key auth (GlucoRelay posts here)
├── auth/
│   ├── login.php                 Dashboard login - issues a JWT
│   ├── update-profile.php        Change name/email - JWT-protected, re-issues JWT
│   └── change-password.php       Change password - JWT-protected, verifies current password
├── devices/                     Create/list/delete devices (JWT-protected)
└── readings/list.php            Read endpoint for the dashboard (JWT-protected)
db/
├── schema.sql
└── seed.php                     One-off: creates the initial user account
public/
└── favicon.svg                  Shared branding with the GlucoRelay Android app's launcher icon
src/
├── api/client.js                Axios instance, attaches the JWT, clears it on 401
├── context/AuthContext.jsx      Login state, backed by localStorage
├── components/                  Shared UI: layout, table, chart, eye-toggle, route guard
└── pages/                        Login, Dashboard, Devices, Account
```

## Security notes

- The device-write endpoint and the user-read/JWT endpoints are fully separate
  code paths with separate credentials - a leaked device API key can only post
  fake readings for that one device, never read anyone's data.
- Device ownership is always re-checked server-side (`WHERE ... AND user_id =
  :user_id`) before any update/delete - a device id alone is never trusted.
- Password changes require the current password (verified server-side) before
  a new one is accepted, and profile/password endpoints are both JWT-protected
  and scoped to the authenticated user's own row only.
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

## Licence

Released under **Creative Commons Attribution-NonCommercial-ShareAlike 4.0
International (CC BY-NC-SA 4.0)** — see [LICENSE.md](LICENSE.md).
