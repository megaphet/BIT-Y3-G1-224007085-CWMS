# Car Wash Management System

## Requirements

- PHP 8.0 or later with PDO and the PDO MySQL driver enabled
- MySQL 8.0 or later
- A PHP web server (for example, Apache with PHP)

## Setup

1. For a new, empty installation, create/import the database by running `database/schema.sql` in MySQL. It is not an in-place migration for an existing database; do not run it over existing tables or data.
2. Set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the PHP server environment. The defaults are `localhost`, `cwms`, `root`, and an empty password; configure a dedicated database account for any non-local deployment.
3. Optionally add the sample wash services by running `database/seed.sql`.
4. Serve this project from your web server. If it is mounted outside the document root, set `APP_BASE_PATH` to its URL path (for example, `/car-wash/`).
5. Register your own account through the website. To grant administrator access, connect to MySQL with a privileged account and update only that account:

   ```sql
   UPDATE users SET role = 'admin' WHERE username = 'your_username';
   ```

   Confirm the affected username before running the update. Public registration always creates a customer; there is no public admin signup or default admin password.

## Features

- Customers can securely register/sign in, manage account details and passwords, add vehicles, request bookings for available services, filter booking history by status, and cancel pending bookings.
- Admins can create, edit, and delete services; create, update, search, sort, and delete bookings; manage customer accounts; and search registered vehicles. Customer accounts with vehicles or bookings cannot be deleted.
- New passwords must contain at least 8 characters, an uppercase letter, a number, and a symbol. Text fields require at least 3 characters and are validated on both the client and server.
- Prices are displayed in Rwandan francs (RWF).
- Passwords use PHP's password hashing API. Forms use CSRF tokens, database access uses native prepared statements with multi-statements disabled, output is escaped, and dashboards enforce the user's stored role.

## Application structure

- `src/Controllers` handles each page's request flow and coordinates model calls.
- `src/Models` owns database queries and persistence, with `Database` managing the shared PDO connection.
- `src/Views` contains page templates and shared presentation partials.
- `src/Support` provides the autoloading bootstrap, route dispatch, rendering, and shared authentication/session helpers.
- Existing public `.php` URLs remain available as thin adapters to the MVC router.

For production, serve the site over HTTPS and set `DB_PASS` and other environment settings outside the source tree.
