<?php
declare(strict_types=1);

if (getenv('APP_ENV') === 'production') {
    ini_set('display_errors', '0');
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3307';
$name = getenv('DB_NAME') ?: 'task_ad_maison';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS');
$pass = $pass !== false ? $pass : 'root';
$charset = 'utf8mb4';

try {
    $pdo = null;
    $lastError = null;
    $ports = array_values(array_unique([$port, '3307', '3306']));
    $passwords = array_values(array_unique([$pass, 'root', '']));
    foreach ($ports as $candidatePort) {
        foreach ($passwords as $candidatePassword) {
            try {
                $pdo = new PDO(
                    "mysql:host={$host};port={$candidatePort};dbname={$name};charset={$charset}",
                    $user,
                    $candidatePassword,
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]
                );
                break 2;
            } catch (PDOException $e) {
                $lastError = $e;
            }
        }
    }
    if (!$pdo) {
        throw $lastError ?? new RuntimeException('MySQL connection unavailable.');
    }
} catch (PDOException|RuntimeException $e) {
    http_response_code(500);
    exit('Database connection failed. Please complete installation.');
}
