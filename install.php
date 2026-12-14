<?php
declare(strict_types=1);

ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}
session_start();

$configDirectory = __DIR__ . '/config';
$configFile = $configDirectory . '/database.local.php';
$lockFile = $configDirectory . '/installed.lock';
$installed = is_file($lockFile);
$error = '';
$success = false;

if (empty($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed) {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['install_csrf'], $csrf)) {
        http_response_code(403);
        $error = 'Security token expired. Refresh this page and try again.';
    } elseif (!is_writable($configDirectory)) {
        $error = 'The config folder is not writable by PHP. Update its hosting file permissions, then retry.';
    } else {
        $host = trim((string)($_POST['db_host'] ?? ''));
        $port = trim((string)($_POST['db_port'] ?? '3306'));
        $name = trim((string)($_POST['db_name'] ?? ''));
        $dbUser = trim((string)($_POST['db_user'] ?? ''));
        $dbPass = (string)($_POST['db_pass'] ?? '');
        $adminName = trim((string)($_POST['admin_name'] ?? ''));
        $adminEmail = strtolower(trim((string)($_POST['admin_email'] ?? '')));
        $adminPass = (string)($_POST['admin_password'] ?? '');

        if ($host === '' || $name === '' || $dbUser === '' || !ctype_digit($port) ||
            (int)$port < 1 || (int)$port > 65535 ||
            strlen($adminName) < 2 || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) ||
            strlen($adminPass) < 10) {
            $error = 'Check the database details and enter a valid admin name, email and password (at least 10 characters).';
        } elseif ($installed) {
            $error = 'This website is already installed.';
        } else {
            $pdo = null;
            $configCreated = false;
            $lockCreated = false;
            try {
                $pdo = new PDO(
                    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
                    $dbUser,
                    $dbPass,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );

                $schemaFile = __DIR__ . '/database/schema.sql';
                $schema = file_get_contents($schemaFile);
                if ($schema === false) {
                    throw new RuntimeException('Could not read database/schema.sql.');
                }
                foreach (preg_split('/;\s*(?:\r?\n|$)/', trim($schema)) as $statement) {
                    $statement = trim($statement);
                    if ($statement !== '') {
                        $pdo->exec($statement);
                    }
                }

                $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn();
                if ($adminCount > 0) {
                    throw new RuntimeException('An admin account already exists in this database. Installer stopped to protect it.');
                }

                $localConfig = "<?php\n"
                    . "declare(strict_types=1);\n\n"
                    . "return " . var_export([
                        'host' => $host,
                        'port' => $port,
                        'name' => $name,
                        'user' => $dbUser,
                        'pass' => $dbPass,
                    ], true) . ";\n";
                $temporaryConfig = $configFile . '.tmp';
                if (file_put_contents($temporaryConfig, $localConfig, LOCK_EX) === false ||
                    !rename($temporaryConfig, $configFile)) {
                    @unlink($temporaryConfig);
                    throw new RuntimeException('Could not save database configuration. Check config folder permissions.');
                }
                $configCreated = true;
                @chmod($configFile, 0600);

                $pdo->beginTransaction();
                $stmt = $pdo->prepare('INSERT INTO admins(name,email,password_hash) VALUES(?,?,?)');
                $stmt->execute([$adminName, $adminEmail, password_hash($adminPass, PASSWORD_DEFAULT)]);
                $temporaryLock = $lockFile . '.tmp';
                if (file_put_contents($temporaryLock, "Installed\n", LOCK_EX) === false ||
                    !rename($temporaryLock, $lockFile)) {
                    @unlink($temporaryLock);
                    throw new RuntimeException('Could not write installation lock. Check config folder permissions.');
                }
                $lockCreated = true;
                $pdo->commit();
                @chmod($lockFile, 0600);
                $installed = true;
                $success = true;
                $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
            } catch (Throwable $e) {
                if ($pdo instanceof PDO && $pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($lockCreated && !$installed && is_file($lockFile)) {
                    @unlink($lockFile);
                }
                if ($configCreated && !$installed && is_file($configFile)) {
                    @unlink($configFile);
                }
                $error = $e instanceof PDOException
                    ? 'Could not connect or initialize the database. Verify the exact MySQL host, database name, username, password and port from your hosting panel.'
                    : $e->getMessage();
            }
        }
    }
}

$dbHost = htmlspecialchars((string)($_POST['db_host'] ?? ''), ENT_QUOTES, 'UTF-8');
$dbPort = htmlspecialchars((string)($_POST['db_port'] ?? '3306'), ENT_QUOTES, 'UTF-8');
$dbName = htmlspecialchars((string)($_POST['db_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$dbUserValue = htmlspecialchars((string)($_POST['db_user'] ?? ''), ENT_QUOTES, 'UTF-8');
$adminNameValue = htmlspecialchars((string)($_POST['admin_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$adminEmailValue = htmlspecialchars((string)($_POST['admin_email'] ?? ''), ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#09111f">
  <title>Install TASK AD MAISON</title>
  <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="auth-wrap">
  <section class="card auth-card">
    <a class="brand" href="/"><span class="brand-mark">TA</span><span>TASK AD MAISON</span></a>
    <?php if ($success): ?>
      <h1>Installation complete</h1>
      <p>Your database is configured and the first admin account is ready.</p>
      <p><a class="btn full" href="/admin/login.php">Go to Admin Login</a></p>
      <p class="muted">For extra safety, delete <code>install.php</code> from your hosting file manager now.</p>
    <?php elseif ($installed): ?>
      <h1>Already installed</h1>
      <p>This installer is locked. Your website is ready.</p>
      <a class="btn full" href="/admin/login.php">Go to Admin Login</a>
    <?php else: ?>
      <h1>Website Installation</h1>
      <p class="muted">Create a MySQL database in your InfinityFree control panel, then enter its connection details below. No code editing is needed.</p>
      <?php if ($error !== ''): ?><p class="badge blocked"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
      <form method="post" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['install_csrf'], ENT_QUOTES, 'UTF-8') ?>">
        <h3>MySQL database details</h3>
        <div class="field"><label>MySQL Hostname</label><input name="db_host" value="<?= $dbHost ?>" placeholder="Example: sqlXXX.infinityfree.com" required></div>
        <div class="grid grid-2">
          <div class="field"><label>Port</label><input name="db_port" value="<?= $dbPort ?>" inputmode="numeric" required></div>
          <div class="field"><label>Database name</label><input name="db_name" value="<?= $dbName ?>" required></div>
        </div>
        <div class="field"><label>Database username</label><input name="db_user" value="<?= $dbUserValue ?>" required></div>
        <div class="field"><label>Database password</label><input type="password" name="db_pass" autocomplete="new-password"></div>
        <h3>First Admin account</h3>
        <div class="field"><label>Admin name</label><input name="admin_name" value="<?= $adminNameValue ?>" required></div>
        <div class="field"><label>Admin email</label><input type="email" name="admin_email" value="<?= $adminEmailValue ?>" required></div>
        <div class="field"><label>Admin password (at least 10 characters)</label><input type="password" name="admin_password" minlength="10" autocomplete="new-password" required></div>
        <button class="btn full" type="submit">Install Website</button>
      </form>
      <p class="muted">The database details are saved in a protected, ignored local config file. The installer locks itself after success.</p>
    <?php endif; ?>
  </section>
</div>
<script src="/assets/js/app.js"></script>
</body>
</html>
