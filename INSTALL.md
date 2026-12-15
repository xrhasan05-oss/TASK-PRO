# TASK AD MAISON - Installation

## Requirements
- PHP 8.1 or newer
- MySQL 8.0 or MariaDB 10.5+
- Apache with mod_rewrite or compatible PHP hosting
- PDO MySQL extension

## InfinityFree / shared hosting setup
1. In the InfinityFree control panel, create a MySQL database and note its exact hostname, database name, username and password. Shared hosting does not allow an uploaded PHP script to create the account/database itself.
2. Upload the project files to the website's `htdocs` directory. Do not edit PHP files or import SQL manually.
3. Visit `https://your-domain.example/install.php`, enter the MySQL details from the control panel and choose the first admin name, email and password.
4. The installer creates the tables, writes the protected database config and locks itself after setup. Delete `install.php` from `htdocs` after successful installation.
5. Login at `/admin/login.php`, then configure site settings, redeem stock, ads and tasks.

The `config/` folder must be writable by PHP during installation. If the installer reports a permission error, set that folder's permissions to the hosting provider's recommended writable setting, run the installer, then restore its recommended permissions. Credentials are stored in `config/database.local.php`, which is excluded from Git and protected from HTTP access.

## Upgrade an already installed website
1. Back up the current database from phpMyAdmin.
2. In phpMyAdmin, select the website database and import `database/upgrade_activation.sql` exactly once. This preserves current users and balances while adding activation and commission tables.
3. Upload the updated files, including `user/activation.php` and `admin/activation.php`.
4. Open `/admin/settings.php` to set the activation fee and both referral commission rates.
5. Add and enable deposit methods in **Admin > Activation & Deposits**. You must manually verify incoming payments in your payment provider before approving a request.
6. If SQL import reports a duplicate `is_popup` column, the migration was already applied; do not run the migration again.

## Upgrade to TASK-PRO final wallet and marketplace specification
1. Take a complete database backup before running SQL.
2. Import `database/upgrade_final_spec.sql` once after the activation upgrade. It adds wallet accounting fields, deposits, withdrawal methods, boost packages, task boosts, notifications, support tickets and wallet ledger tables.
3. Existing balances remain unchanged; the new reserved, pending-withdrawal and total accounting fields start from zero and are updated by subsequent operations.
4. Upload all updated PHP and asset files. Existing admin and user features remain available.
5. Use **Admin > Deposit Methods** for deposit methods and **Admin > Withdrawal Methods** for standard withdrawal methods.
6. Configure boost packages under **Admin > Boost Packages**, then verify deposits/tasks/submissions/withdrawals through their approval pages.

## Local installation
1. Create a MySQL database and import `database/schema.sql`, or use the installer at `/install.php`.
2. When using the installer, enter the database and first-admin details in its setup form.
3. Serve the project root through Apache or PHP:
   `php -S 127.0.0.1:8000 -t .`

## Hosting deployment
Follow the InfinityFree steps above. Enable HTTPS. The database password is not the admin login password. The installer creates database tables in the already-created database; it cannot provision a database from InfinityFree.

## Security operations
- Use strong, unique admin credentials.
- Change PHP and MySQL credentials after installation.
- Back up the database and use HTTPS.
- Redeem codes are distributed using a MySQL transaction, `SELECT ... FOR UPDATE`, and unique code constraints.
- Never grant direct database write access to users.

## Monetag / Adsterra
Paste the actual approved ad script into Admin > Ads. Reward and daily-limit enforcement are performed server-side only after the ad-completion POST is received. For production monetization, configure provider callback or server-to-server verification if the provider offers it.
