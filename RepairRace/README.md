# RepairRace

A simple repair-job marketplace: a customer posts a problem (with a photo/video and a
location pin), verified technicians bid on it (a service cost, plus a transport cost if
they need to travel), the customer picks one, the technician marks the job done, and the
customer can leave an optional rating. An admin verifies technicians and keeps an eye on
everything.

Plain PHP + MySQL + vanilla JS/CSS — no build step, no framework, no API keys required.

## Stack

- **Frontend:** PHP-rendered HTML, one shared stylesheet (`css/style.css`), one shared
  script (`js/main.js`)
- **Maps:** Leaflet.js + OpenStreetMap tiles (free, no API key)
- **Backend:** PHP with `mysqli` (see `includes/Database.php`)
- **Database:** MySQL — schema + seed data in `database/repairrace.sql`

## Running it locally (XAMPP)

1. Start **Apache is not required** — MySQL just needs to be running (e.g. via the XAMPP
   control panel, or `mysql_start.bat`).
2. Import the schema (this drops and recreates the `repairrace` database):
   ```
   path\to\xampp\mysql\bin\mysql.exe -u root < database/repairrace.sql
   ```
3. Check `config/db_config.php` matches your MySQL credentials (defaults: `root`, no
   password — the standard XAMPP setup).
4. From the project root, start PHP's built-in server:
   ```
   path\to\xampp\php\php.exe -S localhost:8000
   ```
5. Open `http://localhost:8000`.

### Demo accounts

Every seeded account uses the password `password123`.

| Role       | Email                  | Notes                        |
|------------|-------------------------|-------------------------------|
| Admin      | admin@repairrace.com    | Verify technicians, manage users/requests |
| Customer   | osman@example.com       | Has two seeded requests with bids |
| Customer   | nadia@example.com       | |
| Technician | rahim@example.com       | Verified, smartphone/laptop |
| Technician | karim@example.com       | Verified, AC/refrigerator |
| Technician | bilal@example.com       | Pending verification (try approving/rejecting as admin) |

## How the flow works

1. **Customer posts a request** (`post-repair.php`) — device type, description, photos,
   an optional video, urgency, and a location pinned on the map.
2. **Verified technicians bid** (`request-detail.php`, viewed from
   `technician-dashboard.php`) — a service cost, and optionally a transport cost if the
   job needs a home visit.
3. **Customer compares bids and picks one** — the request moves to `assigned`.
4. **Technician marks the job complete** once the work is done.
5. **Customer may leave a rating** (1–5 stars + comment) — entirely optional.
6. **Admin** verifies/rejects technician applications, suspends or reactivates users, and
   can remove spam/duplicate requests — from `admin-dashboard.php`.

## Project structure

```
index.php, login.php, contact.php        Public pages
post-repair.php, my-requests.php          Customer pages
request-detail.php                        Shared: bids, timeline, complete, rate
technician-dashboard.php, technician-profile.php
admin-dashboard.php
process_*.php                             Form handlers (one action each)
includes/                                 Database.php, auth.php, helpers.php, header/nav/footer.php
css/style.css, js/main.js                 Single shared stylesheet/script
database/repairrace.sql                   Schema + seed data
uploads/                                  Photo/video uploads (created automatically)
```

## Notes

- Passwords are hashed with `password_hash()` / verified with `password_verify()`.
- SQL values are escaped via `mysqli_real_escape_string` (see `includes/Database.php`);
  this is a simple demo project, not hardened for production — switch to prepared
  statements before deploying anywhere public.
- Uploaded file extensions are whitelisted (images: jpg/jpeg/png/gif/webp, video:
  mp4/mov/webm/avi) and renamed on save.
