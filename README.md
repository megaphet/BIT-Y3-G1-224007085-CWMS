# Car Wash Management System

## Demo

[![Watch the demo](./artifacts/demo/demo-thumbnail.png)](https://drive.google.com/file/d/1yyrX4pSszyM-KUszYaZogoJD3XiVTofQ/view?usp=sharing)

[Watch the system demo video](./artifacts/demo/cwms-demo.mp4)

## Requirements

- PHP 8.0 or later with PDO and the PDO MySQL driver enabled
- MySQL 8.0 or later
- A PHP web server (for example, Apache with PHP)

## Setup

1. For a new, empty installation, create/import the database by running `database/schema.sql` in MySQL. It is not an in-place migration for an existing database; do not run it over existing tables or data.
2. Set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the PHP server environment. The defaults are `localhost`, `cwms`, `root`, and an empty password; configure a dedicated database account for any non-local deployment.
3. Optionally load the local CWMS snapshot by running `database/seed.sql`. It includes users, vehicles, and bookings; account password hashes are replaced with disabled placeholders. Do not load this snapshot into production.
4. Serve this project from your web server. If it is mounted outside the document root, set `APP_BASE_PATH` to its URL path (for example, `/car-wash/`).
5. Register your own account through the website. To grant administrator access, connect to MySQL with a privileged account and update only that account:

   ```sql
   UPDATE users SET role = 'admin' WHERE username = 'your_username';
   ```

   Confirm the affected username before running the update. Public registration always creates a customer; there is no public admin signup or default admin password.

## Features

- Customers can securely register/sign in, manage account details and passwords, perform full vehicle CRUD (add, view, update, delete), request bookings for available services, filter booking history by status, and cancel pending bookings.
- The public service catalogue supports debounced live search and price sorting through a JSON API, with server-rendered results as a no-JavaScript fallback.
- Admins can create, edit, and delete services; create, update, search, sort, and delete bookings; manage customer accounts; and search and delete registered vehicles. Vehicles can be deleted only when they have no bookings or all their bookings are canceled or completed; other bookings must be canceled or completed first. Deleting a vehicle also deletes its completed or canceled bookings. Customer accounts with vehicles or bookings cannot be deleted.
- New passwords must contain at least 8 characters, an uppercase letter, a number, and a symbol. Account and business text fields require at least 3 characters and are validated on both the client and server; search fields accept 1-254 characters, and the service search accepts 1-100 characters.
- Prices are displayed in Rwandan francs (RWF).
- Passwords use PHP's password hashing API. Forms use CSRF tokens, database access uses native prepared statements with multi-statements disabled, output is escaped, and dashboards enforce the user's stored role.

## Interface gallery

The screenshots show the public pages at desktop, tablet, and phone sizes. Phone images are cropped copies so browser chrome and local network addresses are not included.

| Page | Desktop | Tablet | Phone |
|---|---|---|---|
| Home | <img src="./artifacts/responsive-ui/a-pc-home.png" alt="Home page on desktop" width="420"> | <img src="./artifacts/responsive-ui/a-tab-home.png" alt="Home page on tablet" width="250"> | <img src="./artifacts/responsive-ui/public/home-mobile.png" alt="Home page on phone" width="180"> |
| Services | <img src="./artifacts/responsive-ui/b-pc-services.png" alt="Service catalogue on desktop" width="420"> | — | <img src="./artifacts/responsive-ui/public/services-mobile.png" alt="Service catalogue on phone" width="180"> |
| Sign in | <img src="./artifacts/responsive-ui/c-pc-login.png" alt="Sign-in form on desktop" width="420"> | — | <img src="./artifacts/responsive-ui/public/login-mobile.png" alt="Sign-in form on phone" width="180"> |
| Register | <img src="./artifacts/responsive-ui/d-pc-register.png" alt="Registration form on desktop" width="420"> | — | <img src="./artifacts/responsive-ui/public/register-mobile.png" alt="Registration form on phone" width="180"> |

## Application structure

- `src/Controllers` handles each page's request flow and coordinates model calls.
- `src/Models` owns database queries and persistence, with `Database` managing the shared PDO connection.
- `src/Views` contains page templates and shared presentation partials.
- `config/app.php` defines the application root, registers the `App\` autoloader, and loads shared authentication/session helpers.
- `src/Support` provides route dispatch, rendering, and controller/request helpers.
- Existing public `.php` URLs remain available as thin adapters to the MVC router.

## Routes

| Route | Access | Purpose |
|---|---|---|
| `/index.php` | Public | Home page and service catalogue |
| `/api/services.php?q=term&sort=price_asc` | Public | JSON service search; `sort` accepts `price_asc`, `price_desc`, `maturity_asc`, or `maturity_desc`; `q` may be empty |
| `/auth/register.php` | Public | Customer registration |
| `/auth/login.php` | Public | Sign in |
| `/auth/logout.php` | Signed in | LogOut |
| `/customer/dashboard.php` | Customer | Customer dashboard |
| `/customer/account.php` | Customer | Account details and password |
| `/customer/vehicles.php` | Customer | Add, view, search, update, and delete customer vehicles |
| `/customer/bookings.php` | Customer | Request and manage bookings |
| `/admin/dashboard.php` | Admin | Admin dashboard |
| `/admin/services.php` | Admin | Create, update, search, and delete services |
| `/admin/bookings.php` | Admin | Create, update, search, and delete bookings |
| `/admin/customers.php` | Admin | Create, update, search, and delete customer accounts |
| `/admin/vehicles.php` | Admin | Search and conditionally delete registered vehicles |

## Test plan and evidence

The manual scenarios are listed in [TEST_PLAN.md](./TEST_PLAN.md). API/UI smoke checks were run locally against Apache with PHP 8.2.12 and the configured MySQL database:

- `GET /api/services.php?q=wash` returned HTTP 200 with `application/json` and three matching service objects.
- `GET /api/services.php?q=b` accepted a single-character query and returned matching services.
- `GET /api/services.php?sort=price_desc` returned the most expensive service first.
- Service maturity sorting uses the service ID: lower IDs are older and higher IDs are newer.
- `GET /api/services.php?sort=maturity_asc` and `sort=maturity_desc` returned services in ascending and descending ID order.
- `GET /api/services.php?q=zzzz` returned HTTP 200 with an empty `services` array.
- `GET /api/services.php?q%5B%5D=bad` returned HTTP 400 with a JSON type error.
- `GET /index.php?q=wash` returned HTTP 200 and server-rendered matching services.
- In the browser, typing `deluxe` updated the catalogue asynchronously to one matching card and set the page query to `?q=deluxe`.
- `node --check js/app.js`, PHP language-server diagnostics (no PHP errors; minor style hints only), and `git diff --check` passed.

The account, authorization, CSRF, vehicle, and booking scenarios in `TEST_PLAN.md` have not been executed; record their results against a disposable test database before submission.

For production, serve the site over HTTPS and set `DB_PASS` and other environment settings outside the source tree.
