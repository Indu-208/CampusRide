<?php
date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function tracking_response(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    tracking_response(405, [
        'success' => false,
        'message' => 'Only POST requests are accepted.'
    ]);
}

if (!isset($_SESSION['driver_id']) || ($_SESSION['driver_role'] ?? '') !== 'driver') {
    tracking_response(401, [
        'success' => false,
        'message' => 'Driver authentication is required.'
    ]);
}

$sessionToken = $_SESSION['driver_tracking_csrf'] ?? '';
$submittedToken = $_POST['csrf_token'] ?? '';
if ($sessionToken === '' || !is_string($submittedToken) || !hash_equals($sessionToken, $submittedToken)) {
    tracking_response(403, [
        'success' => false,
        'message' => 'The request token is invalid or expired. Refresh the dashboard and try again.'
    ]);
}

$action = $_POST['action'] ?? '';

if ($action === 'start_trip' || $action === 'complete_trip') {
    try {
        require_once __DIR__ . '/../config/database.php';
        $driverId = (int)$_SESSION['driver_id'];
        $pdo->beginTransaction();

        if ($action === 'start_trip') {
            $tripStmt = $pdo->prepare(
                "SELECT id, vehicle_id, route_id
                 FROM trips
                 WHERE driver_id = ?
                   AND trip_date = CURRENT_DATE()
                   AND trip_status = 'scheduled'
                 ORDER BY id DESC
                 LIMIT 1
                 FOR UPDATE"
            );
            $tripStmt->execute([$driverId]);
            $trip = $tripStmt->fetch(PDO::FETCH_ASSOC);

            if (!$trip) {
                $pdo->rollBack();
                tracking_response(409, [
                    'success' => false,
                    'message' => 'There is no scheduled trip available to start.'
                ]);
            }

            $driverStmt = $pdo->prepare(
                'SELECT availability FROM drivers WHERE id = ? FOR UPDATE'
            );
            $driverStmt->execute([$driverId]);
            if ($driverStmt->fetchColumn() !== 'available') {
                $pdo->rollBack();
                tracking_response(409, [
                    'success' => false,
                    'message' => 'The driver is not currently available to start this trip.'
                ]);
            }

            $vehicleStmt = $pdo->prepare(
                "SELECT status FROM vehicles WHERE id = ? FOR UPDATE"
            );
            $vehicleStmt->execute([(int)$trip['vehicle_id']]);
            if ($vehicleStmt->fetchColumn() !== 'active') {
                $pdo->rollBack();
                tracking_response(409, [
                    'success' => false,
                    'message' => 'The assigned vehicle is not active.'
                ]);
            }

            $routeStmt = $pdo->prepare(
                "SELECT id FROM routes WHERE id = ? AND status = 'active' FOR UPDATE"
            );
            $routeStmt->execute([(int)$trip['route_id']]);
            if (!$routeStmt->fetchColumn()) {
                $pdo->rollBack();
                tracking_response(409, [
                    'success' => false,
                    'message' => 'The assigned route is not active.'
                ]);
            }

            $conflictStmt = $pdo->prepare(
                "SELECT id FROM trips
                 WHERE id <> ?
                   AND trip_status = 'ongoing'
                   AND (vehicle_id = ? OR driver_id = ?)
                 LIMIT 1
                 FOR UPDATE"
            );
            $conflictStmt->execute([
                (int)$trip['id'],
                (int)$trip['vehicle_id'],
                $driverId
            ]);
            if ($conflictStmt->fetchColumn()) {
                $pdo->rollBack();
                tracking_response(409, [
                    'success' => false,
                    'message' => 'The driver or vehicle already has an active trip.'
                ]);
            }

            $updateTrip = $pdo->prepare(
                "UPDATE trips
                 SET trip_status = 'ongoing',
                     start_time = COALESCE(start_time, CURRENT_TIMESTAMP())
                 WHERE id = ? AND trip_status = 'scheduled'"
            );
            $updateTrip->execute([(int)$trip['id']]);
            if ($updateTrip->rowCount() !== 1) {
                $pdo->rollBack();
                tracking_response(409, [
                    'success' => false,
                    'message' => 'This trip was already started or changed.'
                ]);
            }

            $pdo->prepare("UPDATE drivers SET availability = 'on_trip' WHERE id = ?")
                ->execute([$driverId]);
            $pdo->commit();
            require_once __DIR__ . '/../services/SmsService.php';
            sendTripStartLocationSms($pdo, (int)$trip['id']);

            tracking_response(200, [
                'success' => true,
                'trip_id' => (int)$trip['id'],
                'trip_status' => 'ongoing',
                'message' => 'Trip started. Enable GPS tracking when ready.'
            ]);
        }

        $tripStmt = $pdo->prepare(
            "SELECT id
             FROM trips
             WHERE driver_id = ?
               AND trip_date = CURRENT_DATE()
               AND trip_status = 'ongoing'
             ORDER BY id DESC
             LIMIT 1
             FOR UPDATE"
        );
        $tripStmt->execute([$driverId]);
        $trip = $tripStmt->fetch(PDO::FETCH_ASSOC);
        if (!$trip) {
            $pdo->rollBack();
            tracking_response(409, [
                'success' => false,
                'message' => 'There is no active trip to complete.'
            ]);
        }

        $driverStmt = $pdo->prepare(
            'SELECT id FROM drivers WHERE id = ? FOR UPDATE'
        );
        $driverStmt->execute([$driverId]);
        if (!$driverStmt->fetchColumn()) {
            $pdo->rollBack();
            tracking_response(409, [
                'success' => false,
                'message' => 'The driver account is no longer available.'
            ]);
        }

        $pdo->prepare(
            "UPDATE trips
             SET trip_status = 'completed', end_time = CURRENT_TIMESTAMP()
             WHERE id = ? AND trip_status = 'ongoing'"
        )->execute([(int)$trip['id']]);

        $otherTripStmt = $pdo->prepare(
            "SELECT id FROM trips
             WHERE driver_id = ? AND id <> ? AND trip_status = 'ongoing'
             LIMIT 1
             FOR UPDATE"
        );
        $otherTripStmt->execute([$driverId, (int)$trip['id']]);
        if (!$otherTripStmt->fetchColumn()) {
            $pdo->prepare(
                "UPDATE drivers SET availability = 'available'
                 WHERE id = ? AND availability = 'on_trip'"
            )->execute([$driverId]);
        }

        $pdo->commit();
        tracking_response(200, [
            'success' => true,
            'trip_id' => (int)$trip['id'],
            'trip_status' => 'completed',
            'message' => 'Trip completed. GPS tracking has stopped.'
        ]);
    } catch (PDOException $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Driver trip transition failed: ' . $e->getMessage());
        tracking_response(500, [
            'success' => false,
            'message' => 'The trip could not be updated. Please try again.'
        ]);
    }
}

if ($action !== 'location') {
    tracking_response(400, [
        'success' => false,
        'message' => 'Unsupported tracking action.'
    ]);
}

$latitudeInput = $_POST['latitude'] ?? null;
$longitudeInput = $_POST['longitude'] ?? null;
$speedInput = $_POST['speed'] ?? '';
$accuracyInput = $_POST['accuracy'] ?? '';
if (
    !is_scalar($latitudeInput) ||
    !is_scalar($longitudeInput) ||
    !is_scalar($speedInput) ||
    !is_scalar($accuracyInput)
) {
    tracking_response(422, [
        'success' => false,
        'message' => 'The GPS coordinates, speed, or accuracy are invalid.'
    ]);
}

$latitude = filter_var($latitudeInput, FILTER_VALIDATE_FLOAT);
$longitude = filter_var($longitudeInput, FILTER_VALIDATE_FLOAT);
$speed = $speedInput === '' ? null : filter_var($speedInput, FILTER_VALIDATE_FLOAT);
$accuracy = $accuracyInput === '' ? null : filter_var($accuracyInput, FILTER_VALIDATE_FLOAT);

if (
    $latitude === false || $longitude === false ||
    !is_finite((float)$latitude) || !is_finite((float)$longitude) ||
    $latitude < -90 || $latitude > 90 ||
    $longitude < -180 || $longitude > 180 ||
    ($speedInput !== '' && (
        $speed === false || !is_finite((float)$speed) || $speed < 0 || $speed > 300
    )) ||
    ($accuracyInput !== '' && (
        $accuracy === false || !is_finite((float)$accuracy) || $accuracy < 0 || $accuracy > 10000
    ))
) {
    tracking_response(422, [
        'success' => false,
        'message' => 'The GPS coordinates or speed are invalid.'
    ]);
}

try {
    require_once __DIR__ . '/../config/database.php';
    $pdo->beginTransaction();

    $tripStmt = $pdo->prepare(
        "SELECT id, vehicle_id
         FROM trips
         WHERE driver_id = ?
           AND trip_date = CURRENT_DATE()
           AND trip_status = 'ongoing'
         ORDER BY id DESC
         LIMIT 1
         FOR UPDATE"
    );
    $tripStmt->execute([(int)$_SESSION['driver_id']]);
    $trip = $tripStmt->fetch();

    if (!$trip) {
        $pdo->rollBack();
        tracking_response(409, [
            'success' => false,
            'message' => 'There is no active trip assigned to your account.'
        ]);
    }

    $insert = $pdo->prepare(
        'INSERT INTO vehicle_locations
            (vehicle_id, trip_id, latitude, longitude, speed, accuracy, recorded_at)
         VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP())'
    );
    $insert->execute([
        (int)$trip['vehicle_id'],
        (int)$trip['id'],
        $latitude,
        $longitude,
        $speed,
        $accuracy
    ]);
    $pdo->commit();

    tracking_response(200, [
        'success' => true,
        'recorded_at' => date('Y-m-d H:i:s'),
        'accuracy_m' => $accuracy,
        'message' => 'Location updated.'
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Driver location update failed: ' . $e->getMessage());
    tracking_response(500, [
        'success' => false,
        'message' => 'Location could not be saved. Please try again.'
    ]);
}
