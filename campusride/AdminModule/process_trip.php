<?php
date_default_timezone_set('Asia/Kolkata');

require_once __DIR__ . '/adminincludes/adminfunctions.php';
require_admin_post();
require_once __DIR__ . '/../config/database.php';

$action = $_POST['action'] ?? 'create';

try {
    if ($action === 'update') {
        $tripId = filter_var($_POST['trip_id'] ?? '', FILTER_VALIDATE_INT);
        $newStatus = $_POST['trip_status'] ?? '';
        if (!$tripId || $tripId < 1 || !in_array($newStatus, ['ongoing', 'completed', 'cancelled'], true)) {
            throw new RuntimeException('invalid');
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT * FROM trips WHERE id=? FOR UPDATE");
        $stmt->execute([$tripId]);
        $trip = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$trip) {
            throw new RuntimeException('not_found');
        }
        $validTransition = (
            $trip['trip_status'] === 'scheduled' && in_array($newStatus, ['ongoing', 'cancelled'], true)
        ) || (
            $trip['trip_status'] === 'ongoing' && in_array($newStatus, ['completed', 'cancelled'], true)
        );
        if (!$validTransition) {
            throw new RuntimeException('invalid_transition');
        }

        if ($newStatus === 'ongoing') {
            $driverAvailability = $pdo->prepare(
                "SELECT availability, user_id FROM drivers WHERE id=? FOR UPDATE"
            );
            $driverAvailability->execute([$trip['driver_id']]);
            $driver = $driverAvailability->fetch(PDO::FETCH_ASSOC);
            if (!$driver || $driver['availability'] !== 'available') {
                throw new RuntimeException('driver_unavailable');
            }
            if (empty($driver['user_id'])) {
                throw new RuntimeException('driver_account_unavailable');
            }
            $vehicleStmt = $pdo->prepare("SELECT status FROM vehicles WHERE id=? FOR UPDATE");
            $vehicleStmt->execute([$trip['vehicle_id']]);
            if ($vehicleStmt->fetchColumn() !== 'active') {
                throw new RuntimeException('vehicle_unavailable');
            }
            $overlap = $pdo->prepare(
                "SELECT id FROM trips
                 WHERE id<>? AND trip_status='ongoing' AND (vehicle_id=? OR driver_id=?) LIMIT 1"
            );
            $overlap->execute([$tripId, $trip['vehicle_id'], $trip['driver_id']]);
            if ($overlap->fetch()) {
                throw new RuntimeException('schedule_conflict');
            }
            $pdo->prepare("UPDATE drivers SET availability='on_trip' WHERE id=?")
                ->execute([$trip['driver_id']]);
        } elseif ($trip['trip_status'] === 'ongoing' && $trip['driver_id'] !== null) {
            $otherTrip = $pdo->prepare(
                "SELECT id FROM trips WHERE driver_id=? AND id<>? AND trip_status='ongoing' LIMIT 1"
            );
            $otherTrip->execute([$trip['driver_id'], $tripId]);
            if (!$otherTrip->fetch()) {
                $pdo->prepare("UPDATE drivers SET availability='available' WHERE id=? AND availability='on_trip'")
                    ->execute([$trip['driver_id']]);
            }
        }

        $endTime = in_array($newStatus, ['completed', 'cancelled'], true) ? date('Y-m-d H:i:s') : null;
        if ($endTime !== null) {
            $pdo->prepare("UPDATE trips SET trip_status=?, end_time=? WHERE id=?")
                ->execute([$newStatus, $endTime, $tripId]);
        } else {
            $pdo->prepare(
                "UPDATE trips
                 SET trip_status=?,
                     start_time=COALESCE(start_time, CURRENT_TIMESTAMP())
                 WHERE id=?"
            )->execute([$newStatus, $tripId]);
        }

        if (in_array($newStatus, ['ongoing', 'completed', 'cancelled'], true)) {
            $driverUserId = isset($driver['user_id'])
                ? (int)$driver['user_id']
                : 0;
            if ($driverUserId < 1 && !empty($trip['driver_id'])) {
                $driverUserStmt = $pdo->prepare('SELECT user_id FROM drivers WHERE id=?');
                $driverUserStmt->execute([(int)$trip['driver_id']]);
                $driverUserId = (int)$driverUserStmt->fetchColumn();
            }

            if ($driverUserId > 0) {
                if ($newStatus === 'ongoing') {
                    $title = 'Trip started';
                    $message = 'Your bus trip has started. Open your CampusRide Driver Dashboard, enable GPS, then select Start Tracking.';
                } elseif ($newStatus === 'completed') {
                    $title = 'Trip completed';
                    $message = 'The admin has completed your trip. Location sharing for this trip has ended.';
                } else {
                    $title = 'Trip cancelled';
                    $message = 'The admin has cancelled your bus trip.';
                }

                $notificationStmt = $pdo->prepare(
                    'INSERT INTO notifications (user_id, title, message, is_read)
                     VALUES (?, ?, ?, 0)'
                );
                $notificationStmt->execute([$driverUserId, $title, $message]);
            }
        }

        log_admin_activity($pdo, 'trip_' . $newStatus, 'Trip ID ' . $tripId);
        $pdo->commit();
        if ($newStatus === 'ongoing') {
            require_once __DIR__ . '/../services/SmsService.php';
            sendTripStartLocationSms($pdo, $tripId);
        }
        header('Location: trips.php?saved=updated');
        exit;
    }

    if ($action !== 'create') {
        throw new RuntimeException('invalid');
    }

    $routeId = filter_var($_POST['route_id'] ?? '', FILTER_VALIDATE_INT);
    $vehicleId = filter_var($_POST['vehicle_id'] ?? '', FILTER_VALIDATE_INT);
    $driverId = filter_var($_POST['driver_id'] ?? '', FILTER_VALIDATE_INT);
    $departure = trim($_POST['departure_time'] ?? '');
    $passengers = filter_var($_POST['passenger_count'] ?? '', FILTER_VALIDATE_INT);
    if (
        !$routeId || $routeId < 1 || !$vehicleId || $vehicleId < 1 ||
        !$driverId || $driverId < 1 || $passengers === false || $passengers < 1 ||
        !preg_match('/^\d{2}:\d{2}$/', $departure)
    ) {
        throw new RuntimeException('invalid');
    }
    $departureValue = DateTime::createFromFormat('!H:i', $departure);
    if (!$departureValue || $departureValue->format('H:i') !== $departure) {
        throw new RuntimeException('invalid');
    }

    $tripDate = date('Y-m-d');
    $startTime = $tripDate . ' ' . $departure . ':00';
    $pdo->beginTransaction();

    $vehicleStmt = $pdo->prepare("SELECT capacity FROM vehicles WHERE id=? AND status='active' FOR UPDATE");
    $vehicleStmt->execute([$vehicleId]);
    $vehicle = $vehicleStmt->fetch(PDO::FETCH_ASSOC);
    if (!$vehicle || (int)$vehicle['capacity'] < $passengers) {
        throw new RuntimeException('vehicle_unavailable');
    }
    $driverStmt = $pdo->prepare(
        "SELECT id, user_id FROM drivers WHERE id=? AND availability='available' FOR UPDATE"
    );
    $driverStmt->execute([$driverId]);
    $driver = $driverStmt->fetch(PDO::FETCH_ASSOC);
    if (!$driver) {
        throw new RuntimeException('driver_unavailable');
    }
    if (empty($driver['user_id'])) {
        throw new RuntimeException('driver_account_unavailable');
    }
    $routeStmt = $pdo->prepare("SELECT id FROM routes WHERE id=? AND status='active'");
    $routeStmt->execute([$routeId]);
    if (!$routeStmt->fetch()) {
        throw new RuntimeException('route_unavailable');
    }

    $conflict = $pdo->prepare(
        "SELECT id FROM trips
         WHERE trip_date=? AND start_time=? AND trip_status IN ('scheduled','ongoing')
           AND (vehicle_id=? OR driver_id=?) LIMIT 1"
    );
    $conflict->execute([$tripDate, $startTime, $vehicleId, $driverId]);
    if ($conflict->fetch()) {
        throw new RuntimeException('schedule_conflict');
    }

    $insert = $pdo->prepare(
        "INSERT INTO trips
         (vehicle_id, driver_id, route_id, trip_date, start_time, end_time, passenger_count, trip_status)
         VALUES (?, ?, ?, ?, ?, NULL, ?, 'scheduled')"
    );
    $insert->execute([$vehicleId, $driverId, $routeId, $tripDate, $startTime, $passengers]);
    $tripId = (int)$pdo->lastInsertId();
    log_admin_activity($pdo, 'trip_scheduled', 'Trip ID ' . $tripId);
    $pdo->commit();
    header('Location: trips.php?saved=1');
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: trips.php?error=' . urlencode($e->getMessage()));
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    header('Location: trips.php?error=save');
}
