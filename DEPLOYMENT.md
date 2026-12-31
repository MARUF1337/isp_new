# MINJU ISP BILLING — cPanel Installation & Deployment Guide

Complete guide for deploying **MINJU ISP BILLING** to standard cPanel Shared Hosting.
No root access, no SSH, no Docker, no Redis, no Supervisor required.

---

## What's in the Package

`minju-isp-cpanel-YYYYMMDD-HHMM.zip` contains:

| Item | Included |
|---|---|
| Full Laravel source (`app/`, `routes/`, `database/`, `resources/`) | ✅ |
| `vendor/` — all Composer dependencies pre-installed | ✅ |
| `public/build/` — compiled CSS/JS + Vite manifest (no Node.js needed) | ✅ |
| `.env.example` — sanitized template (no credentials) | ✅ |
| Installer wizard (browser-based, 5 steps) | ✅ |

**Not included:** real `.env` credentials, logs, caches, git history.

---

## Step 1 — Upload the Package

1. Log in to **cPanel** → open **File Manager**.
2. Navigate to your domain's document root. Recommended: create a subdomain
   (e.g. `billing.yourisp.com`) and use its folder, e.g. `/home/USER/billing.yourisp.com`.
3. **Upload** the zip file there, then right-click → **Extract**.
4. After extraction you'll see the Laravel folders (`app`, `vendor`, `public`, …).

### Choose your document root

- **Option A (best, if your host allows document-root change):**
  In cPanel → **Domains** → set the domain's *Document Root* to
  `/home/USER/billing.yourisp.com/public`. Done — the app is served directly.

- **Option B (document root cannot be changed):**
  Upload contents to a folder (e.g. `/home/USER/minju-app`), then move the
  **contents of `public/`** into `public_html/` and edit `public_html/index.php`:

  ```php
  require __DIR__.'/../minju-app/vendor/autoload.php';
  $app = require_once __DIR__.'/../minju-app/bootstrap/app.php';
  ```

  Also copy `public/.htaccess` and `public/build/` into `public_html/` alongside it.

---

## Step 2 — PHP Version

1. cPanel → **MultiPHP Manager** (or **Select PHP Version**).
2. Set the domain to **PHP 8.3** or **8.4**.
3. In **Select PHP Version → Extensions**, confirm these are on:
   `pdo_mysql`, `mysqli`, `openssl`, `mbstring`, `curl`, `zip`, `xml`, `gd`, `fileinfo`, `intl` (optional).

---

## Step 3 — Create the MySQL Database

1. cPanel → **MySQL Database Wizard**.
2. Create database, e.g. `cpuser_minju` (cPanel prefixes your username).
3. Create a database user + strong password, e.g. `cpuser_minju`.
4. Grant **ALL PRIVILEGES**.
5. **Write down:** full database name, full username, and password.

---

## Step 4 — Create `.env`

1. In File Manager, inside the Laravel root (the folder containing `artisan`),
   create a file named `.env`.
2. Copy from `.env.example` and fill in:

```env
APP_NAME="MINJU ISP BILLING"
APP_ENV=production
APP_KEY=
APP_URL=https://billing.yourisp.com

APP_LOCALE=en
APP_TIMEZONE=Asia/Dhaka

LOG_CHANNEL=daily
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=cpuser_minju
DB_USERNAME=cpuser_minju
DB_PASSWORD=your-db-password

SESSION_DRIVER=database
SESSION_LIFETIME=120
QUEUE_CONNECTION=database
CACHE_STORE=database

FILESYSTEM_DISK=public
```

> [!IMPORTANT]
> Leave `APP_KEY=` empty — the installer generates it. On cPanel you cannot
> run `php artisan key:generate`, so the installer creates and saves it for you.

---

## Step 5 — Run the Browser Installer

1. Visit `https://billing.yourisp.com/install`.
2. **Step 1 – Welcome:** read requirements → *Start Installation*.
3. **Step 2 – Requirements:** all items must show **OK**. If *Storage writable*
   fails, right-click `storage/` in File Manager → **Permissions** → set `755`
   (recursive for `storage/framework`).
4. **Step 3 – Database:** enter DB name / user / password from Step 3.
   The installer tests the connection, writes `.env`, and **runs all migrations**.
5. **Step 4 – Admin account:** create your super-admin, set company name/phone/address.
6. **Step 5 – Finish:** log in at `/login`.

---

## Step 6 — Cron Jobs (Automation)

cPanel → **Cron Jobs** → add **once per minute** (replace paths with your own):

```cron
* * * * * /usr/local/bin/php /home/USER/billing.yourisp.com/artisan schedule:run >> /dev/null 2>&1
```

This single cron drives all automation:

| Job | Frequency | Purpose |
|---|---|---|
| `minju:process-expirations` | every 5 min | Disable expired PPP secrets, move them to the expired profile, disconnect sessions, retry queued router ops |
| `minju:sync-router-status` | every 5 min | Refresh router online/offline + CPU/uptime |
| `minju:sync-onus` | every 15 min | Re-check ONUs on each OLT over Telnet (brand auto-detect) and refresh the ONU list |
| `queue:work --stop-when-empty` | every minute | Drain pending MikroTik operations (database queue) |
| Retry queued router ops | on demand | Router offline handling — operations auto-retry |

One-time backfill (after configuring **Setup Settings → Expired Profiles**): move accounts
that expired *before* the expired-profile shift existed onto the expired profile:

```bash
php artisan minju:sync-expired-profiles
```

### ONU discovery (OLT re-check)

ONU lists are populated from the OLT's **Telnet CLI** (works without the PHP
SNMP extension). Each OLT needs a Telnet username/password (**Edit OLT**), then:

```bash
php artisan minju:sync-onus            # sync all enabled OLTs
php artisan minju:sync-onus --olt=3    # only OLT id 3
```

The brand (Huawei/ZTE/VSOL/Aveis/C-Data/BDCOM/Fiberhome/Nokia/…) is auto-detected from the version banner.
It also runs automatically every 15 minutes, or from the **Sync ONUs (re-check)**
button on the OLT page. Parsing produced nothing? The result banner shows a CLI
output preview to help adjust the command set for unusual firmware.

> [!NOTE]
> The "PHP SNMP extension is not installed" message on **Check Ports** only
> affects the SNMP reachability probe — install `php-snmp` to enable it.
> ONU sync does not need it.

> [!TIP]
> If `/usr/local/bin/php` doesn't exist, find the CLI binary in cPanel
> (e.g. `/opt/alt/php83/usr/bin/php` on CloudLinux, or check
> *Select PHP Version → php.ini* path). Hosts like Namecheap/Hostinger
> document the path in their cron examples.

---

## Step 7 — MikroTik Router Connection

1. Admin → **Routers** → *Add Router*: name, IP/hostname, API port (default `8728`,
   API-SSL `8729`), username, password (encrypted at rest), branch/zone.
2. Click **Test Connection** — the diagnostic page reports step-by-step:
   DNS resolution → TCP reachability → TLS handshake → API auth → permissions → latency.
3. If every test fails with *connection timeout*, the cause is almost always the
   **hosting firewall** (shared hosts block outbound ports except 80/443/21 etc.):
   - Open a cPanel support ticket asking to allow outbound TCP to your router's
     API port, or
   - Ask your host to enable the PHP `sockets`/`fsockopen` outbound rule.
4. On the MikroTik side: ensure the API service is enabled
   (`/ip service enable api` or `api-ssl`), the router firewall allows your
   hosting IP, and the API user has read/write policy.
5. Use **existing PPP/Hotspot profiles only** — Packages map to profiles already
   present on the router; the software never creates profiles or pools.

> [!WARNING]
> If your shared host blocks all non-web outbound ports, MikroTik provisioning
> will not work from that host. Choose an ISP-friendly host (most BD hosts allow
> custom outbound ports on request) or expose the router API via a forwarded
> port/VPN on your network.

---

## Step 8 — Post-Install Hardening

- Delete the installer marker file if you ever re-run: the wizard locks itself
  once `app.installed` is set.
- File Manager → set `.env` permission to `600`.
- Backups: cPanel → **Backup Wizard** (include the MySQL DB + Laravel folder).
- HTTPS: cPanel → **SSL/TLS Status** → *AutoSSL* enable for the domain.
- In Admin → **Settings**: set company info, monthly collection target,
  notification preferences, dashboard widgets on/off.

---

## Local Development (Windows, optional)

- PHP 8.3 binary: `tools/php83/php.exe`
- Start: `php artisan serve --host=127.0.0.1 --port=8000`
- MySQL: XAMPP MariaDB on `127.0.0.1:3306`, database `minju_isp`
- Rebuild the deploy zip any time:
  `powershell -ExecutionPolicy Bypass -File .\minju-isp\build-package.ps1`

---

## Troubleshooting

| Symptom | Fix |
|---|---|
| HTTP 500 after upload | Check `storage/logs/laravel.log`; usually `.env` missing or PHP version < 8.3 |
| "Storage writable" fails in installer | Set `storage/` and `bootstrap/cache/` to 755 recursive |
| Migrations fail at step 3 | Confirm DB name/user exactly as cPanel created (with prefix) |
| Blank page / assets 404 | Ensure `public/build/` was uploaded; check document root points at `public/` |
| Router test times out | Hosting firewall blocks the API port — see Step 7 |
| Cron not running | Verify PHP CLI path; check cPanel *Cron Email* for errors |
| Session errors | `sessions` table exists only after installer runs; make sure Step 5 completed |
