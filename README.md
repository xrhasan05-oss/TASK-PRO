# TASK AD MAISON

Complete PHP + MySQL task, ad earning, referral and automatic redeem website.

- Frontend: HTML, CSS, JavaScript
- Backend: Core PHP 8 with PDO
- Database: MySQL/MariaDB
- Separate user and admin panels
- Secure password hashing, CSRF protection, sessions, transactions and row locks

For a fresh hosting account, create a MySQL database in the hosting control panel, upload the project files, then open `/install.php` and enter the database and first-admin details. The installer initializes the database and locks after successful setup. Existing installations must back up their database and import `database/upgrade_activation.sql` once in phpMyAdmin before deploying the updated files. See `INSTALL.md` for hosting instructions.

The TASK-PRO final specification includes admin-approved deposits, wallet available/reserved/pending accounting, user-created task budgets, task marketplace and proofs, boost packages, withdrawal methods, notifications and support tickets. Existing installations should then import `database/upgrade_final_spec.sql` once. Both SQL migrations preserve existing records and add tables or columns incrementally.

The premium APK download frontend is available at `/app-download.php`. It reads optional release metadata from `uploads/app/releases.json` and enables a download only when the referenced APK exists in `/uploads/apk/`. The protected admin preview is `/admin/apk.php`; secure server-side APK upload/publish functionality can be connected later.