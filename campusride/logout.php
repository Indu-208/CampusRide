

<?php

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allow logout only through POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: home.php");
    exit;
}

// Verify CSRF token
$token = $_POST['logout_token'] ?? '';

if (
    empty($_SESSION['logout_token']) ||
    !hash_equals($_SESSION['logout_token'], $token)
) {
    header("Location: profile.php");
    exit;
}

// Clear only user session keys.
unset(
    $_SESSION['user_id'],
    $_SESSION['user_name'],
    $_SESSION['user_email'],
    $_SESSION['logout_token'],
    $_SESSION['profile_token'],
    $_SESSION['login_token'],
);

// Preserve an active administrator session if this browser is also signed in as admin.
if (empty($_SESSION)) {
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}

// Redirect to home page
header("Location: home.php");
exit;

?>

