# Ashford University Portal

PHP and MySQL student, faculty, Admin, and statistics portals.

## Requirements

- PHP 8.1+ with PDO MySQL
- MySQL 8 or a compatible MariaDB release
- Apache or PHP-FPM behind a web server

## Configuration

Copy `.env.example` to `.env`, set private database and mail credentials, and restrict `.env` to the application service account (`chmod 600`). The repository intentionally contains no user accounts, credentials, or academic database exports.

## Database

`database/schema.sql` contains schema only. Migration files are for the specific schema versions stated in their headers; back up an existing database and apply only migrations it needs. Do not import row-data SQL exports from private project storage. For the prepared AWS deployment, transfer the separately supplied database export over a restricted channel and import it only into the intended database.

## Local server

Configure `.env`, serve the project root with the supported PHP web server, and use the installer only for a new empty database. Disable or remove the installer after creating the initial Admin account.

### Fresh database for review

Create an empty MySQL database named `ashford_university_v3`, configure `.env`, then import `database/schema.sql` followed by `database/demo_seed.sql`. The schema is a V3 snapshot. The legacy migrations are retained for reference and should not be replayed against that snapshot.

The seed provides catalog and Degree Audit reference data with fictional department chair placeholders. Use `install.php` to create the initial Admin on a fresh local setup, then create demo accounts and sections through the Admin portal. The seed contains no student grades, enrollments, or login credentials.
