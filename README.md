# Campus Hub

**Campus service platform for university students and staff.** Students book rooms, report campus issues and send feedback; administrators approve bookings, resolve reports and review feedback from one dashboard.

Built as my Final Year Project for the Bachelor of Information Technology (Hons) at the University of Cyberjaya (2025–2026).

![Student dashboard](docs/screenshots/student-dashboard.png)

## Features

**Students**
- Book a room with a live availability check (no double bookings for the same time slot)
- Weekly room calendar: see free and booked slots, click a free slot to open a pre-filled booking
- Track bookings (pending, approved, rejected), cancel pending ones and add approved ones to a calendar (.ics)
- Report campus issues with an optional photo
- Send feedback with a 1–5 star rating and an optional photo
- Notifications when a booking is approved or rejected
- Profile, password change, and a light/dark mode switch on every page
- Works on phones (fixed top bar with a slide-out menu)

**Administrators**
- Dashboard with booking, report and student statistics
- Analytics: most-booked rooms, busiest start times, booking decisions and report status (last 30 days, 90 days or all time)
- Activity log of sign-ins, blocked sign-in attempts and admin actions
- Approve or reject booking requests
- Review and resolve issue reports, filter by status
- Review feedback, filter by rating

## Tech stack

PHP 8 · MySQL / MariaDB · HTML5, CSS3, JavaScript · Apache · Docker

## Security

- Prepared statements for every database query that uses input (SQL injection)
- `password_hash` / `password_verify` for passwords, session ID regenerated at login
- Sign-in lockout: 5 wrong passwords in 15 minutes locks that account for 15 minutes (plus a per-IP limit)
- Sessions end after 30 minutes without activity; session cookie is HttpOnly and SameSite=Lax (Secure on HTTPS)
- Activity log for sign-ins, failed and blocked attempts, password changes and booking/report decisions
- CSRF token on every form; all actions that change data are POST requests
- Output escaped with `htmlspecialchars` (XSS)
- Role checks on every admin page; JSON APIs require a logged-in user
- Image uploads checked by real file type, limited to 3 MB, given random names, and scripts are blocked in the uploads folder
- Database credentials kept out of the code (environment variable or a git-ignored local file)

## Screenshots

| | |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Book a room](docs/screenshots/book-a-room.png) |
| ![My bookings](docs/screenshots/my-bookings.png) | ![Notifications](docs/screenshots/notifications.png) |
| ![Admin dashboard](docs/screenshots/admin-dashboard.png) | ![Admin reports](docs/screenshots/admin-reports.png) |
| ![Room calendar](docs/screenshots/room-calendar.png) | ![Admin analytics](docs/screenshots/admin-analytics.png) |

## Run it locally (XAMPP)

1. Copy the project into `C:\xampp\htdocs\campus-hub`.
2. In phpMyAdmin, create a database called `campus_system` and import `database/schema.sql`.
   Optional: also import `database/demo_data.sql` to fill the calendar and analytics with made-up demo activity.
3. Open `http://localhost/campus-hub/`.

The local default connection is `root` with no password. For other settings, copy `includes/db.local.example.php` to `includes/db.local.php` and fill in your details.

**Demo accounts** (created by `schema.sql`, change them after deploying):

| Role | Email | Password |
|---|---|---|
| Student | student@campushub.demo | Student@2026 |
| Admin | admin@campushub.demo | Admin@2026 |

## Deploy

- **Shared hosting (for example InfinityFree):** upload the files to `htdocs`, import `database/schema.sql` in phpMyAdmin (optionally `database/demo_data.sql`), and create `includes/db.local.php` with the hosting database details.
- **Docker / Railway:** build the included `Dockerfile` and set `MYSQL_URL=mysql://user:password@host:3306/database`.

## Project results

- 38 test cases (unit, integration, system and user acceptance), 100% pass rate
- User survey with 193 respondents: 4.22 / 5.00 overall satisfaction

## Author

**Mousab Omer Hassan Saeed** · [LinkedIn](https://linkedin.com/in/mousab-omer-b979342a0) · [GitHub](https://github.com/2m-3ox)
