# TASK AD MAISON - Installation

## Requirements
- PHP 8.1 or newer
- MySQL 8.0 or MariaDB 10.5+
- Apache with mod_rewrite or compatible PHP hosting
- PDO MySQL extension

## Local installation
1. Create a MySQL database and import `database/schema.sql`.
2. Configure database access using environment variables:
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
   - `APP_ENV=production`
   On shared hosting without environment-variable support, copy `config/database.local.example.php` to `config/database.local.php` and replace its placeholder values with the database credentials shown in the hosting control panel. Do not edit `index.php` for database settings and do not upload the real credentials to GitHub. The local credentials file is Git-ignored and the `config/` directory is denied over HTTP.
3. Serve the project root through Apache or PHP:
   `php -S 127.0.0.1:8000 -t .`
4. Open `/admin/setup.php` to create the first admin account.
5. Configure site settings, redeem stock, ads and tasks from the admin panel.

## Hosting deployment
1. Upload all project files above public HTML or configure the domain to the project root.
2. Create/import the MySQL database using the hosting control panel.
3. Set environment variables, or create `config/database.local.php` from the example file and enter the exact database host, name, username, port, and password from the hosting control panel. The database password is not the admin login password.
4. Enable HTTPS and set PHP `session.cookie_secure` automatically through the HTTPS request.
5. Ensure `uploads/` and PHP session directories are writable if used by your PHP host.
6. Remove or restrict `database/` from public access after deployment; the included `.htaccess` denies SQL files.

## Security operations
- Use strong, unique admin credentials.
- Change PHP and MySQL credentials after installation.
- Back up the database and use HTTPS.
- Redeem codes are distributed using a MySQL transaction, `SELECT ... FOR UPDATE`, and unique code constraints.
- Never grant direct database write access to users.

## Monetag / Adsterra
Paste the actual approved ad script into Admin > Ads. Reward and daily-limit enforcement are performed server-side only after the ad-completion POST is received. For production monetization, configure provider callback or server-to-server verification if the provider offers it.
