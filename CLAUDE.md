# CLAUDE.md

Project: GlucoRelayEndpoint — PHP/MySQL API + React dashboard that receives glucose
readings from the GlucoRelay Android app (E:\GlucoRelay) and shows them to the
authenticated owner.

Audience: personal/public (not an FE-student project). Host: DreamHost eventually;
Laragon locally for now.

Full details: [README.md](README.md). Database/table design: [db/schema.sql](db/schema.sql).

## Non-obvious environment notes

- Laragon's Apache document root is already repointed at `E:\GlucoRelayEndpoint`
  (see `C:\laragon\etc\apache2\sites-enabled\00-default.conf`) — no vhost/alias
  needed, `http://localhost/api/...` serves this project's `api/` directly.
- MariaDB 12.3 via Laragon on 3306. Use
  `C:\laragon\bin\mysql\MariaDB 12.3\bin\mariadb.exe` (not the MySQL 8.4 client
  also bundled — it fails auth over the local socket). Pass credentials via
  `--defaults-extra-file`, never `-p<password>` on the command line.
- DB: `glucorelay`, user `developer` (granted explicitly — `developer` only has
  rights on `test_%` databases by default). Credentials live in
  `api/.config.json` (gitignored; see `api/.config.example.json` for the shape).
- Composer isn't on PATH — invoke via
  `php C:\laragon\bin\composer\composer.phar <cmd>`.
- Stack: React + Vite + JavaScript (not TypeScript) + PHP + MySQL, per the user's
  standing conventions. JWT auth for the dashboard; a separate per-device Bearer
  API key (not JWT) authenticates GlucoRelay's writes to `api/glucose-readings.php`.
- All CSS lives in `src/index.css` (CSS variables as design tokens, BEM-ish class
  names) — no inline `style={{...}}` in JSX, per standing instruction. Caught and
  fixed real violations once already; check for `style={{` creeping back in before
  calling any UI change done.
- Apache/mod_php doesn't pass the `Authorization` header to PHP by default - fixed
  via `.htaccess` rewrite + a `getallheaders()` fallback in `api/db.php`. If
  Bearer-token auth ever mysteriously 401s with a correct token, check
  `.htaccess`/`AllowOverride` before suspecting the JWT/API-key logic.
- `.htaccess` lives in `public/.htaccess`, **not the project root** - Vite only
  copies `public/` into `dist/` on build. A root-level copy works locally
  (Laragon serves the project folder directly) but silently vanishes on a real
  deploy. Learned this the hard way on the first live DreamHost deploy - see
  README's "Deploying to a live host" for the other two gotchas hit at the same
  time (missing `api/.config.json`/`api/vendor/` since both are gitignored, and
  the DB host needing to be DreamHost's actual MySQL hostname, not `127.0.0.1`).

## Status

V1 built and verified end-to-end (see README's "Status" section) — single seeded
user account, no public signup yet, but full self-service account management
(name/email/password change, `src/pages/AccountPage.jsx`) is in. Table prefix
`gr_`. Shares branding with the GlucoRelay Android app via `public/favicon.svg`
(same background colour + droplet path as its launcher icon).

Known accepted tradeoff: JWT stored in `localStorage`, not an httpOnly cookie —
flagged by react-doctor, documented rather than fixed, since cookie-based auth is
an architecture change, not a bug fix (would need CSRF handling, SameSite/
credentialed-CORS config, and doesn't change much for a single-user personal
dashboard with no third-party content rendering). Revisit if this ever moves
beyond personal use.
