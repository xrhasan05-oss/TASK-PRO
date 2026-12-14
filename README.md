# TASK AD MAISON

Complete PHP + MySQL task, ad earning, referral and automatic redeem website.

- Frontend: HTML, CSS, JavaScript
- Backend: Core PHP 8 with PDO
- Database: MySQL/MariaDB
- Separate user and admin panels
- Secure password hashing, CSRF protection, sessions, transactions and row locks

For a fresh hosting account, create a MySQL database in the hosting control panel, upload the project files, then open `/install.php` and enter the database and first-admin details. The installer initializes the database and locks after successful setup. Existing installations must back up their database and import `database/upgrade_activation.sql` once in phpMyAdmin before deploying the updated files. See `INSTALL.md` for hosting instructions.