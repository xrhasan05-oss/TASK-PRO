<?php
declare(strict_types=1);

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): void {
    if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], (string)$_POST['csrf_token'])) {
        http_response_code(403);
        exit('Invalid security token.');
    }
}

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function flash(string $key, ?string $message = null): ?string {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return null;
    }
    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}

function money(float $amount): string {
    return '৳' . number_format($amount, 2);
}

function setting(PDO $pdo, string $key, string $default = ''): string {
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? (string)$row['setting_value'] : $default;
}

function transaction(PDO $pdo, int $userId, string $type, float $amount, string $status = 'completed', ?string $description = null): void {
    $stmt = $pdo->prepare('INSERT INTO transactions (user_id,type,amount,status,description,transaction_id) VALUES (?,?,?,?,?,?)');
    $stmt->execute([$userId, $type, $amount, $status, $description, 'TXN-' . strtoupper(bin2hex(random_bytes(8)))]);
}

function wallet_ledger(PDO $pdo, int $userId, string $type, float $debit, float $credit, ?string $referenceType = null, ?int $referenceId = null, ?string $description = null): void {
    $stmt = $pdo->prepare('SELECT balance,reserved_balance FROM users WHERE id=?');
    $stmt->execute([$userId]);
    $wallet = $stmt->fetch();
    $balance = $wallet ? (float)$wallet['balance'] : 0;
    $reserved = $wallet ? (float)$wallet['reserved_balance'] : 0;
    $insert = $pdo->prepare('INSERT INTO wallet_ledger(user_id,type,debit,credit,balance_after,reserved_after,reference_type,reference_id,description) VALUES(?,?,?,?,?,?,?,?,?)');
    $insert->execute([$userId,$type,$debit,$credit,$balance,$reserved,$referenceType,$referenceId,$description]);
}

function notify(PDO $pdo, int $userId, string $title, string $body, string $type = 'general'): void {
    $stmt = $pdo->prepare('INSERT INTO notifications(user_id,title,body,type) VALUES(?,?,?,?)');
    $stmt->execute([$userId,$title,$body,$type]);
}
