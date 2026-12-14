# TASK AD MAISON - Installation

## Requirements
- PHP 8.1 or newer
- MySQL 8.0 or MariaDB 10.5+
- Apache with mod_rewrite or compatible PHP hosting
- PDO MySQL extension

## Local installation
1. Create a MySQL database and import `database/schema.sql`.
2. Set database environment variables:
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
   - `APP_ENV=production`
3. Serve the project root through Apache or PHP:
   `php -S 127.0.0.1:8000 -t .`
4. Open `/admin/setup.php` to create the first admin account.
5. Configure site settings, redeem stock, ads and tasks from the admin panel.

## Hosting deployment
1. Upload all project files above public HTML or configure the domain to the project root.
2. Create/import the MySQL database using the hosting control panel.
3. Set environment variables. If the host does not expose environment variables, edit `config/database.php` to use hosting-provided credentials.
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
