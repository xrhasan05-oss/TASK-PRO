<?php
declare(strict_types=1);

if (getenv('APP_ENV') === 'production') {
    ini_set('display_errors', '0');
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

$localConfigFile = __DIR__ . '/database.local.php';
$localConfig = is_file($localConfigFile) ? require $localConfigFile : [];
if (!is_array($localConfig)) {
    throw new RuntimeException('config/database.local.php must return an array.');
}

$databaseValue = static function (string $environmentKey, string $configKey, string $default) use ($localConfig): string {
    $environmentValue = getenv($environmentKey);
    if ($environmentValue !== false) {
        return $environmentValue;
    }

    return isset($localConfig[$configKey]) ? (string)$localConfig[$configKey] : $default;
};

$host = $databaseValue('DB_HOST', 'host', '');
$port = $databaseValue('DB_PORT', 'port', '3306');
$name = $databaseValue('DB_NAME', 'name', '');
$user = $databaseValue('DB_USER', 'user', '');
$pass = $databaseValue('DB_PASS', 'pass', '');
$charset = 'utf8mb4';

try {
    if ($host === '' || $name === '' || $user === '') {
        throw new RuntimeException('Database has not been configured.');
    }
    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset={$charset}",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException|RuntimeException $e) {
    http_response_code(500);
    exit('Database connection failed. Check the credentials in config/database.local.php or hosting environment variables.');
}
