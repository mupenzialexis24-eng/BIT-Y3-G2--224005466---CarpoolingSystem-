# Online Carpooling System

A vanilla PHP/MySQL/JavaScript university project for drivers offering rides, passengers booking seats and recording shared payments. Project title: **Online Carpooling System**. Built around the assignment's four entities: `users`, `trips`, `bookings`, `payments`.


## 1. Requirements

- PHP 8.1+ with PDO MySQL extension
- MySQL 8+ or MariaDB 10.4+
- Apache (XAMPP is suitable)
- Modern browser

## 2. Installation (XAMPP)

1. Copy the `online-carpooling-system` folder into `C:\xampp\htdocs\` (Windows) or the Apache document root.
2. Copy `config.example.php` to `config.php` in the project root.
3. Edit `config.php` with your MySQL host, database name, username and password. Keep `config.php` private; do not commit real credentials.
4. Start Apache and MySQL from the XAMPP control panel.
5. Open phpMyAdmin, import `database/schema.sql`, then import `database/seed.sql`.
6. Browse to `http://localhost/online-carpooling-system/public/`.
7. For a proper deployment, configure Apache's document root to the project's `public/` directory so `src/`, `database/`, `config.php` and `storage/` cannot be requested directly.

The demo accounts in `seed.sql` are sample data. Their sample password is intended for local demonstration only; create a fresh account or replace the demo hashes before any shared deployment. Do not use demo credentials in production.

## 3. MVC architecture and folder structure

This follows the Day 8 lecture boundaries: **Models** own queries/persistence and return data; **Controllers** coordinate input, validation, model calls and responses; **Views** render escaped HTML only; **Services** hold reusable business rules; **Support** provides shared database, flash, view and security helpers. `public/index.php` is the single front controller and maps each route to a dedicated controller action.

```text
online-carpooling-system/
├── config.example.php       # copy to config.php and configure
├── database/
│   ├── schema.sql           # four-table schema, keys and indexes
│   └── seed.sql             # sample demo data
├── public/
│   ├── index.php            # front controller and route table
│   └── assets/              # CSS and vanilla JavaScript
├── src/
│   ├── Controllers/         # dedicated HTTP controllers by feature
│   ├── Models/              # PDO queries and persistence
│   ├── Services/            # business rules and reusable validation
│   ├── Support/             # database connection and helpers
│   └── Views/               # HTML presentation templates
├── storage/logs/            # private application log; writable by PHP
├── tests/test-plan.md       # 18 manual test cases
└── README.md
```

### Controller responsibilities

- `HomeController`: public landing page.
- `AuthController`: registration, login and logout.
- `DashboardController`: authenticated overview.
- `TripController`: trip listing, create/update and POST-only delete.
- `BookingController`: HTTP coordination for booking workflows; delegates seat/inventory business rules to `BookingService`.
- `PaymentController`: payment records.
- `UserController`: administrator user management.
- `ApiController`: JSON live-trip search endpoint.

## 4. Database design and relationships

- `users.user_id` is the PK. A user can own many trips and make many bookings.
- `trips.trip_id` is the PK; `trips.driver_id` is an FK to `users.user_id`.
- `bookings.booking_id` is the PK; `trip_id` references trips and `passenger_id` references users. `(trip_id, passenger_id)` is unique to prevent duplicate reservations by one passenger for the same trip.
- `payments.payment_id` is the PK; `booking_id` references bookings and is unique (one payment record per booking in this simplified scope).

The four tables store atomic values, keep each entity's attributes with its key, and avoid copying user/trip descriptive data into transaction rows. This supports 3NF for the specified scope. Foreign keys use `RESTRICT` to protect referenced records. Booking creation locks the trip row in a transaction and updates the remaining seats atomically.

## 5. Routes

| Route | Method | Purpose |
|---|---|---|
| `?route=home` | GET | Landing page |
| `?route=register` | GET/POST | Registration |
| `?route=login` | GET/POST | Authentication |
| `?route=logout` | POST | Sign out |
| `?route=dashboard` | GET | Signed-in dashboard |
| `?route=trips` | GET | Trip list and search |
| `?route=trip-form` | GET/POST | Create or edit trip |
| `?route=trip-delete` | POST | Delete trip |
| `?route=bookings` | GET | List bookings |
| `?route=booking-form` | GET/POST | Create or edit booking |
| `?route=booking-delete` | POST | Delete booking |
| `?route=payments` | GET | List payments |
| `?route=payment-form` | GET/POST | Create or edit payment |
| `?route=payment-delete` | POST | Delete payment |
| `?route=users` | GET | Admin user list |
| `?route=user-form` | GET/POST | Admin create/edit user |
| `?route=user-delete` | POST | Admin delete user |
| `?route=api/trips&q=kigali` | GET | JSON trip search |

The API response shape is `{"data":[...],"meta":{"count":N}}`. It returns HTTP 200 for successful search and HTTP 500 with a generic JSON message for an unexpected error.

## 6. Security controls

- `password_hash()` and `password_verify()` for passwords.
- PDO prepared statements for SQL values.
- `htmlspecialchars()` through `e()` for HTML output.
- Random per-session CSRF token checked on every state-changing POST.
- Server-side validation in `Validator`; browser validation is only convenience.
- Session ID regeneration at login and registration; HttpOnly and SameSite cookie flags.
- Admin authorization for user management; trip edit/delete ownership check.
- POST-only deletes and foreign-key constraints.
- Generic production errors; detailed exceptions go to `storage/logs/app.log`.

## 7. Important scope notes

This is an educational carpooling prototype, not a production transport/payment platform. Payment records are manually recorded; no real mobile-money/card gateway is connected. Email/OTP verification, messaging, ratings, maps, automated refunds, and production-grade rate limiting are outside the supplied assignment scope. Before production use, add HTTPS, secure cookie settings, environment-based secrets, least-privilege DB credentials, rate limiting, audit logging, backups, payment-provider integration and full authorization checks for each record.

## 8. Test and demonstration

Run all cases in `tests/test-plan.md`; record actual outcomes and attach screenshots or Network/SQL evidence. Do not mark planned tests as passed until executed.

## Edit-form reliability fix (10 December 2026)

The edit workflows explicitly retain the record ID in the form action and hidden POST field. Trip edit formats the stored MySQL `DATETIME` as the browser-required `YYYY-MM-DDTHH:MM` value and converts it back before validation and persistence. Booking edit now submits its required booking status field; previously the validator rejected the form because that field was absent. Payment and user edit forms also retain their IDs explicitly. See the additional `EDIT-01` to `EDIT-07` regression cases in `tests/test-plan.md`.


## Passenger search and booking workflow
Live passenger search renders each matching open trip with a **Book this ride** action. Selecting it opens the booking form with the selected `trip_id` preselected. Visitors who are not signed in are directed to login before booking. The booking service locks the trip row, checks availability, creates the booking and decrements available seats in one database transaction. Full, cancelled and sold-out trips are excluded from live search.
