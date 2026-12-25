# Eduloopers by TechLoopers — MySQL platform foundation

This folder starts a clean PHP 8+ / MySQL 8 foundation alongside the preserved RosarioSIS legacy source. It does not overwrite or silently claim to convert the old PostgreSQL application.

## Stack
- PHP 8.1+ with PDO MySQL
- MySQL 8.0+
- Server-rendered PHP pages
- Role-based sign-in foundation: admin, teacher, student, parent

## Setup
1. Create a MySQL database and import `database/schema.mysql.sql`.
2. Configure environment variables on the PHP host:
   - `DB_HOST`
   - `DB_PORT` (default 3306)
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
3. Set the web document root to `platform/public`.
4. Create the first administrator using PHP's `password_hash()` and insert it into `users`. Never use a shared/default production password.

Example secure hash generation:
```bash
php -r "echo password_hash('CHANGE_THIS_TO_A_LONG_UNIQUE_PASSWORD', PASSWORD_DEFAULT), PHP_EOL;"
```

Then insert the user with role `admin`, status `active`, and the generated hash.

## Current status
The initial deliverable includes the MySQL schema foundation, PDO connection, CSRF-protected sign-in, session handling, sign-out, and role-specific dashboard navigation cards. The cards are placeholders, not completed CRUD modules. Admissions, attendance entry, fee collection, timetable, gradebook, reports, notifications, audit logs, password reset, and automated tests still need implementation.

## Legacy compatibility and licensing
The original RosarioSIS files are preserved in the repository and are PostgreSQL-specific. They are not made MySQL-compatible by this starter. Review the upstream GPL-2.0 license and attribution obligations before distributing a combined derivative.
