<?php

function admin_csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf_token'];
}

function require_admin_post(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['admin_id'])) {
        header('Location: adminlogin.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: dashboard.php');
        exit;
    }

    $sessionToken = $_SESSION['admin_csrf_token'] ?? '';
    $submittedToken = $_POST['admin_csrf_token'] ?? '';
    if ($sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(403);
        exit('Invalid or expired request token. Refresh the page and try again.');
    }
}

function log_admin_activity(PDO $pdo, string $action, ?string $details = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, action, details, ip_address)
         VALUES (NULL, ?, ?, ?)'
    );
    $stmt->execute([
        $action,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? null
    ]);
}
