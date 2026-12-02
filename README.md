# Polarix

PHP 8 + MySQL implementation of the first functional Polarix flow.

## Functional flow

`Sign in -> Register sale -> Persist sale details -> Decrease product stock`

The implementation uses a static frontend, a modular PHP API, PDO prepared statements, password hashing, sessions, role-aware users, transactions, foreign keys, separate services, and integration tests.

## Architecture

- `public/index.html` and `public/assets/`: frontend markup, styles, and browser behavior.
- `public/api/`: one HTTP endpoint per responsibility (`products.php`, `suppliers.php`, `restock.php`, `customers.php`, `closings.php`, `users.php`, `dashboard.php`, `login.php`, and `sales.php`).
- `src/`: reusable application services and HTTP helpers.
- `config/`: environment loading and database connection.

Copy `.env.example` to `.env` and replace every value with the credentials for your local environment. The application intentionally fails when a required environment variable is missing; it does not use database credentials hardcoded in PHP.

## Local setup with XAMPP

1. Start Apache and MySQL.
2. For a new database, run `database/schema.sql` in phpMyAdmin.
3. If the previous four-table version is already installed, run `database/migrate_complete.sql` once instead.
4. Copy `.env.example` to `.env` and configure the database variables.
5. Run `php database/seed.php` to create or update demo data.
6. Serve the `public` directory from Apache or PHP's development server.

The default XAMPP configuration in this project uses MySQL port `3307`.

The complete model includes users, products, sales, sale details, inventory, suppliers, supplier requests, product entries, attended customers, and cash closings. The `observations` fields use `TEXT`.

## Integration test

Set `POLARIX_TEST_DSN` to a test MySQL database and run:

```bash
php tests/integration.php
```

## End-to-end test

With Apache serving the `public` directory, or with PHP's development server running, execute:

```bash
POLARIX_BASE_URL=http://127.0.0.1:8080 php tests/e2e.php
```

The E2E test verifies login, role authorization, sale persistence, and inventory reduction through HTTP.

## Continuous integration

`.github/workflows/ci.yml` configures MySQL, loads the schema and demo data, checks PHP syntax, and runs the integration and E2E tests on every push and pull request.
