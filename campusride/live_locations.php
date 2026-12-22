<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

$isAdmin = isset($_SESSION['admin_id']);
$isStudent = isset($_SESSION['user_id']) &&
    !isset($_SESSION['driver_id']) &&
    !$isAdmin;

if (!$isAdmin && !$isStudent) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Student or admin authentication is required.'
    ]);
    exit;
}

try {
    require_once __DIR__ . '/config/database.php';
    $stmt = $pdo->query(
        "SELECT t.id AS trip_id, t.trip_status, t.start_time, t.end_time,
                v.id AS vehicle_id, v.vehicle_name, v.vehicle_number,
                r.route_name, r.end_location,
                u.full_name AS driver_name,
                vl.latitude, vl.longitude, vl.speed, vl.recorded_at,
                TIMESTAMPDIFF(SECOND, vl.recorded_at, CURRENT_TIMESTAMP()) AS location_age_seconds
         FROM trips t
         JOIN vehicles v ON v.id = t.vehicle_id
         LEFT JOIN routes r ON r.id = t.route_id
         LEFT JOIN drivers d ON d.id = t.driver_id
         LEFT JOIN campusride_users u ON u.id = d.user_id
         LEFT JOIN vehicle_locations vl ON vl.id = (
             SELECT latest.id
             FROM vehicle_locations latest
             WHERE latest.trip_id = t.id
             ORDER BY latest.recorded_at DESC, latest.id DESC
             LIMIT 1
         )
         WHERE t.trip_date = CURRENT_DATE()
           AND t.trip_status IN ('scheduled', 'ongoing', 'completed')
           AND (t.trip_status <> 'completed' OR t.end_time >= DATE_SUB(CURRENT_TIMESTAMP(), INTERVAL 2 HOUR))
         ORDER BY CASE t.trip_status
                    WHEN 'ongoing' THEN 0
                    WHEN 'scheduled' THEN 1
                    ELSE 2
                  END,
                  t.id DESC"
    );

    $locations = [];
    foreach ($stmt->fetchAll() as $row) {
        $status = 'waiting_driver';
        $age = $row['location_age_seconds'] === null
            ? null
            : (int)$row['location_age_seconds'];

        if ($row['trip_status'] === 'completed') {
            $status = 'completed';
        } elseif ($row['trip_status'] === 'ongoing') {
            if ($row['recorded_at'] === null) {
                $status = 'waiting_gps';
            } elseif ($age === null || $age < 0 || $age > 60) {
                $status = 'stale';
            } else {
                $status = 'live';
            }
        }

        $isLive = $status === 'live';
        $locations[] = [
            'trip_id' => (int)$row['trip_id'],
            'vehicle_id' => (int)$row['vehicle_id'],
            'vehicle_name' => $row['vehicle_name'],
            'vehicle_number' => $row['vehicle_number'],
            'driver_name' => $row['driver_name'] ?: 'Not assigned',
            'route_name' => $row['route_name'] ?: 'Route not available',
            'destination' => $row['end_location'] ?: 'Not available',
            'trip_status' => $row['trip_status'],
            'location_status' => $status,
            'latitude' => $isLive ? (float)$row['latitude'] : null,
            'longitude' => $isLive ? (float)$row['longitude'] : null,
            'speed' => $isLive && $row['speed'] !== null ? (float)$row['speed'] : null,
            'recorded_at' => $row['recorded_at'],
            'location_age_seconds' => $age
        ];
    }

    echo json_encode([
        'success' => true,
        'freshness_seconds' => 60,
        'locations' => $locations
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
} catch (PDOException $e) {
    error_log('Live location query failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Live tracking information is temporarily unavailable.'
    ]);
}
