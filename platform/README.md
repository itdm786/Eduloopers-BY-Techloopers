# Eduloopers by TechLoopers — PHP + MySQL application

This folder contains the independent PHP 8+ / MySQL application foundation. The legacy PostgreSQL source is preserved separately and is not automatically converted by this application.

## Requirements
- PHP 8.1 or newer
- MySQL 8.0 or compatible MariaDB version
- PHP extensions: PDO and PDO MySQL
- HTTPS for production

## Install on shared hosting
1. Create a MySQL database and database user in your hosting control panel.
2. Open that database in phpMyAdmin and import `database/schema.mysql.sql`.
3. Import `database/seed.sql` into the same selected database for sample classes, subjects, academic year and a welcome notice. No fake student or staff personal records are inserted.
4. Copy `config/config.local.example.php` to `config/config.local.php` and enter your actual database host, database name, username and password. Keep the private file out of Git.
5. Set the website document root to `platform/public`. If your host cannot set a document root, ask for a public_html deployment layout that keeps app/config/database files outside the web root.
6. Visit `/install.php` once to create the first administrator. Use a unique password of at least 12 characters.
7. Sign in at `/login.php`. The installer blocks itself after the first user is created; remove or restrict install.php after setup as an additional precaution.

## Current implemented scope
- PDO MySQL connection and secure local configuration option
- CSRF-protected login, session regeneration and logout
- First administrator installer with password hashing
- Role-aware dashboard and navigation
- Admin data entry/list pages for students, staff, classes, subjects, attendance, fee invoices, exams and announcements
- Teacher access to attendance entry and exam schedule viewing
- Starter academic year, classes, subjects and welcome announcement seed data

## Important limitations
This is an initial operational MVP, not yet a complete school ERP. Fee payment collection/reconciliation, exam marks and report cards, timetable management, parent-child linking and parent/student self-service portals, password reset, detailed permissions, audit logs, exports, automated tests and production security review remain to be completed. Student and staff accounts created by an administrator receive the initial password entered on the form; communicate credentials securely and require a password-change workflow before broad deployment.

## Database compatibility
The schema is intended to be imported after selecting the target database in phpMyAdmin. It does not attempt to create a database with a hard-coded name, so prefixed shared-hosting database names are supported.

## Licensing
Review the repository's GPL-2.0 license and applicable upstream copyright obligations before redistribution.
