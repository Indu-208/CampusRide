<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

if (!isset($_SESSION['driver_id']) || ($_SESSION['driver_role'] ?? '') !== 'driver') {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Driver authentication is required.'
    ]);
    exit;
}

try {
    require_once __DIR__ . '/../config/database.php';
    $stmt = $pdo->prepare(
        'SELECT n.title, n.message, n.created_at
         FROM notifications n
         JOIN drivers d ON d.user_id=n.user_id
         WHERE d.id=?
         ORDER BY n.created_at DESC, n.id DESC
         LIMIT 5'
    );
    $stmt->execute([(int)$_SESSION['driver_id']]);
    $notifications = $stmt->fetchAll();

    $activeTripStmt = $pdo->prepare(
        "SELECT EXISTS(
             SELECT 1 FROM trips
             WHERE driver_id=? AND trip_date=CURRENT_DATE() AND trip_status='ongoing'
         )"
    );
    $activeTripStmt->execute([(int)$_SESSION['driver_id']]);

    echo json_encode([
        'success' => true,
        'active_trip' => (bool)$activeTripStmt->fetchColumn(),
        'notifications' => $notifications
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
} catch (PDOException $e) {
    error_log('Driver notification query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Notifications are temporarily unavailable.'
    ]);
}
