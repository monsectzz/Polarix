# Polarix

PHP 8 + MySQL implementation of the first functional Polarix flow.

## Functional flow

`Sign in -> Register sale -> Persist sale details -> Decrease product stock`

The implementation uses PDO prepared statements, password hashing, sessions, role-aware users, transactions, foreign keys, separate services, and an integration test.

## Local setup with XAMPP

1. Start Apache and MySQL.
2. For a new database, run `database/schema.sql` in phpMyAdmin.
3. If the previous four-table version is already installed, run `database/migrate_complete.sql` once instead.
4. Run `php database/seed.php` to create or update demo data.
4. Configure database variables if your MySQL credentials are not the defaults.
5. Serve the project from Apache and call `public/api/login.php` and `public/api/sales.php`.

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
