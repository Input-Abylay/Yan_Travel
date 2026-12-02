# Yandex Travel — tour search and booking

End-term project for the Web Programming course: a web application for searching and booking tours.
**PHP 8 + SQLite (PDO)**, plain HTML/CSS (no frameworks), JavaScript (Fetch API, JSON).
The user interface is in Russian.

Users search the catalog with filters and sorting, book a trip (the price is calculated on the server),
cancel bookings, save tours to favorites and leave reviews after a completed trip.
Administrators manage tours, bookings, users, reviews and messages, view a dashboard with charts
and SQL reports, and run automated tests.

---

## Team and responsibilities

| Member | Area | Main files |
|---|---|---|
| Shakarbekov Zhakhongir | Database, server-side logic, security, JSON API | `database/`, `includes/`, `api/`, `router.php`, `.htaccess` |
| Mukhametbay Nurtay | User-facing part: pages, forms, AJAX catalog, booking, profile | root `*.php` pages, `js/` (except admin scripts), `images/` |
| Abylay Almaskhanov | Admin panel, SQL reports, testing, styles and responsive layout | `admin/`, `js/admin*.js`, `tests/`, `TESTING.md`, `css/` |

---

## Quick start

Requires **PHP 8.1+** with the `pdo_sqlite`, `mbstring` and `fileinfo` extensions
(included in XAMPP, MAMP, OpenServer and almost any hosting).

```bash
cd Yan_Travel
php -S localhost:8000 router.php
```

Open <http://localhost:8000>. **The database is created automatically** on the first request
from `database/schema.sql` and `database/seed.sql` (file `database/travel.sqlite`).

**XAMPP / MAMP / OpenServer:** copy the folder into `htdocs` and open `http://localhost/Yan_Travel/`.
URLs are built automatically, so the site works both from the domain root and from a subfolder.

**Reset to demo data:** Admin panel → "Сбросить демо-данные" (Reset demo data), or delete `database/travel.sqlite`.

**Automated tests:** `php tests/run.php` (or Admin panel → "Тесты").

### Test accounts

| Role | Email | Password | What to check |
|---|---|---|---|
| Administrator | `admin@travel.ru` | `admin123` | Admin panel: CRUD, statuses, reports, tests |
| User | `ivan@mail.ru` | `ivan12345` | Bookings in every status, favorites, can leave a review |
| User | `aliya@mail.ru` | `aliya12345` | Another user's bookings for access-control checks |
| Users | `damir@`, `maria@`, `arman@`, `kate@`, `timur@`, `anna@`, `sergey@`, `zhanna@`, `oleg@mail.ru` | `demo12345` | `zhanna` and `oleg` have no bookings |

The login page has "fill in" buttons for the demo accounts.

### Deployment

1. Upload all project files (except `database/travel.sqlite` if you want a fresh database).
2. Give the web server write access to `database/` and `uploads/`.
3. On Apache, `.htaccess` blocks access to `includes/`, `database/`, `tests/` and to `.sqlite/.sql` files;
   PHP execution is disabled in `uploads/`. On nginx, add equivalent `location ... { deny all; }` rules.

#### Vercel

Vercel has no built-in PHP, so the project uses the community runtime `vercel-php` (see `vercel.json`).
All requests go to `api/vercel.php`, which reuses `router.php` exactly like `php -S` does locally,
so internal folders stay closed.

1. Import the GitHub repository in Vercel, Framework Preset: **Other**, leave build and output settings empty.
2. In **Settings → Environment Variables** add `APP_SECRET` — a random string of at least 32 characters
   (for example, the output of `openssl rand -hex 32`).
3. Deploy. Every push to `main` redeploys the site automatically.

Vercel runs several independent copies of the site, so file-based sessions do not work there
(login fails with "form expired"). On Vercel the session is stored in a cookie signed with HMAC-SHA256
using `APP_SECRET` (`includes/session_cookie.php`): the browser can read it but cannot forge it.

Vercel's file system is read-only, so on Vercel the database and uploaded photos are stored in `/tmp`
(`includes/config.php`). Each copy of the site has its own database, recreated from `seed.sql` when Vercel
starts it, so changes made on the demo site (bookings, edits in the admin panel, new accounts) are temporary.

---

## Project structure

```
Yan_Travel/
├── index.php            Home: search, popular tours, categories (SQL: LEFT JOIN + COUNT)
├── tours.php            Catalog: search, filters, sorting, pagination (AJAX via api/tours.php)
├── tour.php             Tour page: description, features, reviews (AJAX), favorites, similar tours
├── booking.php          Booking: server-side validation, server-side price, transaction
├── confirmation.php     Confirmation + status history (own bookings only)
├── login.php            Login: bcrypt, brute-force protection, return to the requested page
├── register.php         Registration: AJAX email check, photo upload
├── logout.php           Logout (POST + CSRF only)
├── profile.php          Account: edit profile, change password, bookings (AJAX cancel), favorites, delete account
├── about.php            About (numbers from the DB), terms, privacy
├── contacts.php         Contacts, FAQ, feedback form → messages table
├── admin/
│   ├── index.php        Dashboard: aggregates, chart (AJAX api/stats.php), upcoming departures
│   ├── tours.php        Tours: search, filter, pagination, hide/show, delete
│   ├── tour_form.php    Create and edit a tour (+ photo upload)
│   ├── bookings.php     Bookings: filters by status/dates/text, status change (AJAX), history (AJAX)
│   ├── users.php        Users: statistics, role change, delete
│   ├── reviews.php      Reviews: filter by rating, delete with rating recalculation
│   ├── messages.php     Messages: read/unread, delete
│   ├── reports.php      11 SQL reports with the query text and results
│   ├── tests.php        Run the automated tests in the browser
│   └── reset.php        Reset demo data
├── api/                 JSON endpoints (Fetch API)
│   ├── tours.php        GET  search / filters / sorting / pagination
│   ├── check_email.php  GET  is the email available
│   ├── favorites.php    POST add/remove a favorite
│   ├── reviews.php      GET list / POST new review
│   ├── bookings.php     GET booking + history / POST cancel (owner) or change status (admin)
│   └── stats.php        GET chart statistics (admin)
├── includes/
│   ├── bootstrap.php    Loads modules, error handlers, security headers
│   ├── config.php       Settings and business rules (discounts, limits, status transitions)
│   ├── db.php           PDO + SQLite, automatic database creation, transactions
│   ├── auth.php         Sessions, roles, CSRF, brute-force protection
│   ├── session_cookie.php  Signed cookie sessions for Vercel
│   ├── validation.php   Server-side validation, safe file uploads
│   ├── tours.php        Search, filters, tour CRUD
│   ├── bookings.php     Booking business logic
│   ├── reviews.php      Reviews (rating recalculation) and favorites
│   ├── reports.php      Non-trivial SQL queries for reports
│   ├── header.php, footer.php, admin_start.php, admin_end.php, tour_card.php, error_page.php
├── js/
│   ├── main.js          apiFetch (Fetch + CSRF + error handling), toasts, menu, confirmations, counters
│   ├── validation.js    Client-side validation (same rules as on the server)
│   ├── tours.js         AJAX catalog: loading, empty, error, retry, pagination
│   ├── favorites.js     ♥ without page reload
│   ├── reviews.js       Review without reload + rating update
│   ├── booking.js       Live price calculation, form validation
│   ├── auth.js          Login/registration, AJAX email check, password strength
│   ├── profile.js       Profile editing, booking cancellation (AJAX)
│   ├── contacts.js      Feedback form validation
│   ├── admin.js         Status change (AJAX), history modal, tour form
│   └── admin-dashboard.js  Revenue/bookings chart from api/stats.php
├── css/style.css        All styles: variables, components, 3 responsive breakpoints
├── database/
│   ├── schema.sql       Schema: 12 tables, PK/FK, UNIQUE, CHECK, indexes
│   └── seed.sql         Test data: 12 users, 23 tours, 51 bookings, 23 reviews…
├── tests/
│   ├── test_cases.php   30 automated tests
│   └── run.php          Command-line runner
├── uploads/             Uploaded avatars and tour photos
├── router.php           Router for `php -S` and Vercel (blocks internal folders)
├── vercel.json          Vercel deployment (PHP runtime, all requests → api/vercel.php)
├── .htaccess            Same protection for Apache
├── TESTING.md           Test cases and error-handling demonstration
└── README.md
```

---

## Database (SQLite)

Why SQLite: the database is a single file and needs no separate server, so the project starts with one command
and runs on any hosting. It still supports everything required: foreign keys (`PRAGMA foreign_keys = ON`),
`CHECK`, `UNIQUE`, cascading deletes, transactions, subqueries, `GROUP BY / HAVING` and date functions.

| # | Table | Purpose | Relations and constraints |
|---|---|---|---|
| 1 | `users` | Users and administrators | `email UNIQUE COLLATE NOCASE`, `role CHECK IN ('user','admin')` |
| 2 | `countries` | Country dictionary | `name UNIQUE` |
| 3 | `tour_types` | Holiday types | `code UNIQUE` |
| 4 | `departure_cities` | Departure cities | `name UNIQUE` |
| 5 | `room_types` | Room types and price multiplier | `CHECK coefficient 1..3` |
| 6 | `tours` | Tours | FK → countries, tour_types (`RESTRICT`); `CHECK` on price, nights, stars, rating, meal plan |
| 7 | `tour_features` | Tour features (1:N) | FK → tours `ON DELETE CASCADE` |
| 8 | `bookings` | Bookings | FK → users (`CASCADE`), tours (`SET NULL` — history is kept), cities, room_types; `CHECK` on travelers and status |
| 9 | `booking_status_log` | Booking status history | FK → bookings (`CASCADE`), users (`SET NULL`) |
| 10 | `reviews` | Reviews | FK → tours, users (`CASCADE`); `UNIQUE(tour_id, user_id)`; `CHECK rating 1..5` |
| 11 | `favorites` | Favorites (M:N) | composite `PRIMARY KEY(user_id, tour_id)` |
| 12 | `messages` | Feedback messages | FK → users `SET NULL` (guests can write without an account) |

### Non-trivial queries (used in the application)

All reports live in `includes/reports.php`; their SQL and results are shown in **Admin panel → SQL reports**.

| # | Query | What it demonstrates | Where it is shown |
|---|---|---|---|
| 1 | Service summary | `COUNT`, `SUM`, `AVG`, `MAX`, scalar subqueries | Dashboard, api/stats.php |
| 2 | Bookings and revenue by month | dates (`strftime`, `date(..., '-11 months')`), `GROUP BY` | Dashboard chart |
| 3 | Popular countries | 3-table `JOIN` + `SUM/AVG` + `GROUP BY` + `HAVING COUNT >= 2` | Reports |
| 4 | Statistics by holiday type | 2× `LEFT JOIN`, `COUNT DISTINCT`, `AVG`, `SUM` | Reports, api/stats.php |
| 5 | Top customers | `JOIN` + `SUM/COUNT/MAX` + `HAVING SUM > 150000` | Reports |
| 6 | Tours priced above their type's average | correlated subquery | Reports |
| 7 | Customers without bookings | `LEFT JOIN … IS NULL`, date difference with `julianday` | Reports |
| 8 | Upcoming departures (30 days) | dates + `BETWEEN` + 3× `JOIN` + multiple conditions | Dashboard |
| 9 | Tour popularity | `LEFT JOIN` + subquery in `FROM` + `COUNT/AVG/MAX` | Reports |
| 10 | How far ahead people book | `julianday`, `AVG/MIN/MAX`, `JOIN` | Reports |
| 11 | Bookings by status | `GROUP BY` + subquery for the percentage | Dashboard |

Also in the code: the catalog (`includes/tours.php → searchTours`) filters by 5 conditions with 5 sort options,
`LIMIT/OFFSET` and `LEFT JOIN favorites`; user bookings use a `NOT EXISTS` subquery (can the user leave a review);
the admin user and tour tables use `LEFT JOIN + GROUP BY` (booking count and revenue); bookings can be filtered by date range.

### Transactions

`transaction()` in `includes/db.php` runs `BEGIN` / `COMMIT` and does a `ROLLBACK` on any error.

- **Creating a booking:** `INSERT bookings` + `INSERT booking_status_log`.
- **Changing status / cancelling:** `SELECT` → checks → `UPDATE bookings` + `INSERT booking_status_log`.
- **Review:** `INSERT reviews` + `UPDATE tours` (rating recalculation); deleting a review recalculates it back.
- **Saving a tour:** country (`INSERT OR IGNORE`) + tour + rebuilding the feature list.

---

## End-term requirements coverage

### 1. Structure and functionality
- **19 pages**: 10 public/user pages + 9 admin panel sections.
- Shared header, navigation (current section highlighted) and footer — `includes/header.php`, `footer.php`.
- Search, filters, sorting and **pagination**: catalog, admin tours, bookings, users, reviews, messages.
- Separate user and administrator interfaces with different permissions (`requireLogin()`, `requireAdmin()`).

### 2. HTML and CSS
- Semantic markup: `header`, `nav`, `main`, `section`, `article`, `aside`, `footer`, `figure`, `dl`, `details`, `fieldset/legend`, `time`.
- Accessibility: a `label` for every field, `aria-invalid` + `aria-describedby` for errors, `aria-live` for results and notifications,
  `aria-current`, `aria-pressed`, a "skip to content" link, focus on the first invalid field, keyboard support (Esc closes the menu and modals).
- Responsive layout: 3 breakpoints (1100, 960, 640 px), burger menu, card-style tables in the profile, horizontal scrolling for wide tables.

### 3. PHP
- Registration, login, logout, profile management (editing, password change confirmed with the current password, photo, account deletion).
- Server-side validation of every form (`includes/validation.php`); errors are shown under the fields and entered values are kept.
- Full CRUD: tours (C/R/U/D + hide), bookings (C/R/U status/D), users (C via registration/R/U/D), reviews (C/R/D), messages (C/R/U/D), favorites.
- Business logic: price calculation (children −50%, room +20%/+50%), booking window (tomorrow … +365 days), no duplicate bookings,
  only future bookings can be cancelled, allowed status transitions, a trip can't be completed before departure,
  reviews only after a completed trip, rating recalculation.
- Errors: 400/403/404/500 pages, a single JSON error format in the API, PDO exceptions are caught and logged.

### 4. Database — see the section above (12 tables, 11 reports + catalog queries, transactions).

### 5. JavaScript (DOM and events)
Client-side validation of all forms; live price calculation; character counters; photo preview; password strength;
instant filtering of admin tables; modal window; chart switcher; toast notifications; `confirm()` before
deleting/cancelling/changing status/booking; double-submit protection.

### 6. AJAX, JSON and web services
6 PHP endpoints in `api/` and 8 asynchronous operations via `fetch` (`js/main.js → apiFetch`):
catalog, email check, favorites, review, booking cancellation, status change, booking history, chart statistics.
Each one has a loading indicator and handles success, empty results and errors (network, HTTP codes, invalid JSON),
with a "Retry" button. For a demo: `api/tours.php?simulate=error` and `?simulate=slow`.

### 7. Security
| Threat | Protection | Where |
|---|---|---|
| SQL injection | PDO prepared statements only, `ATTR_EMULATE_PREPARES = false`, sorting from a whitelist | `includes/db.php`, all queries |
| XSS | `e()` = `htmlspecialchars` on output, `escapeHtml()` in JS | `includes/helpers.php`, `js/main.js` |
| Passwords | `password_hash` (bcrypt), `password_verify`, automatic rehash | `register.php`, `login.php` |
| CSRF | Token in every POST form and in the `X-CSRF-Token` header for fetch; logout is POST-only | `includes/auth.php` |
| Other users' data | Booking owner is checked on the server; someone else's booking = 404 | `getBookingForUser()`, `cancelBookingByUser()` |
| Permissions | `requireAdmin()` on every admin page, `apiRequireAdmin()` in the API | `admin/*`, `api/*` |
| Sessions | `httponly`, `SameSite=Lax`, `session_regenerate_id` on login, 2-hour timeout | `startSession()`, `loginUser()` |
| Brute force | 5 failed attempts → 60-second lock; the same message for "no such email" and "wrong password" | `login.php` |
| File uploads | Type detected from content (`finfo`), up to 1 MB, random file name, no PHP execution in `uploads/` | `validateUpload()`, `uploads/.htaccess` |
| Internal files | `includes/`, `database/`, `tests/` are not reachable from the browser | `.htaccess`, `router.php` |
| Other | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`; detailed errors only on localhost | `includes/bootstrap.php` |

### 8. Testing — see **TESTING.md**: 30 automated tests + 15 manual test cases + 3 documented edge cases.

### 9. Submission
Source code, `database/schema.sql` + `database/seed.sql`, images, setup instructions and test accounts are all in this repository.

---

## Notes

- Destination photos are from [Unsplash](https://unsplash.com); the YS Text font is loaded from a CDN.
- This is a student project: emails (booking confirmation, password recovery) are not actually sent.
- The "Yandex" brand is used for educational purposes only; the project is not affiliated with Yandex.
