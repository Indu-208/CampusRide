<?php
require_once __DIR__ . '/adminincludes/adminfunctions.php';
require_admin_post();
require_once __DIR__ . '/../config/database.php';

$action = $_POST['action'] ?? 'create';
$routeId = filter_var($_POST['route_id'] ?? '', FILTER_VALIDATE_INT);

try {
    if (in_array($action, ['activate', 'deactivate'], true)) {
        if (!$routeId || $routeId < 1) {
            throw new RuntimeException('invalid');
        }
        $pdo->beginTransaction();
        $routeStmt = $pdo->prepare("SELECT id FROM routes WHERE id=? FOR UPDATE");
        $routeStmt->execute([$routeId]);
        if (!$routeStmt->fetch()) {
            throw new RuntimeException('not_found');
        }
        if ($action === 'deactivate') {
            $activeTrip = $pdo->prepare(
                "SELECT id FROM trips WHERE route_id=? AND trip_status IN ('scheduled','ongoing') LIMIT 1"
            );
            $activeTrip->execute([$routeId]);
            if ($activeTrip->fetch()) {
                throw new RuntimeException('in_use');
            }
        }
        $status = $action === 'activate' ? 'active' : 'inactive';
        $pdo->prepare("UPDATE routes SET status=? WHERE id=?")->execute([$status, $routeId]);
        log_admin_activity($pdo, 'route_' . ($action === 'activate' ? 'activated' : 'suspended'), 'Route ID ' . $routeId);
        $pdo->commit();
        header('Location: adminroutes.php?saved=' . ($action === 'activate' ? 'activate' : 'suspended'));
        exit;
    }

    if (!in_array($action, ['create', 'update'], true)) {
        throw new RuntimeException('invalid');
    }

    $code = trim($_POST['route_code'] ?? '');
    $name = trim($_POST['route_name'] ?? '');
    $stops = trim($_POST['stops'] ?? '');
    $distance = filter_var($_POST['distance_km'] ?? '', FILTER_VALIDATE_FLOAT);
    $minutes = filter_var($_POST['duration_mins'] ?? '', FILTER_VALIDATE_INT);
    $vehicleInput = trim($_POST['assigned_vehicle'] ?? '');
    $vehicleId = $vehicleInput === '' ? null : filter_var($vehicleInput, FILTER_VALIDATE_INT);
    $status = strtolower(trim($_POST['status'] ?? 'active'));
    $stopNames = array_values(array_unique(array_filter(array_map('trim', explode(',', $stops)), 'strlen')));

    if (
        $code === '' || $name === '' || !$stopNames || $distance === false || $distance < 0 ||
        $minutes === false || $minutes < 1 ||
        !in_array($status, ['active', 'inactive'], true) ||
        ($vehicleInput !== '' && ($vehicleId === false || $vehicleId < 1)) ||
        ($action === 'update' && (!$routeId || $routeId < 1))
    ) {
        throw new RuntimeException('invalid');
    }

    $pdo->beginTransaction();
    if ($action === 'update') {
        $current = $pdo->prepare("SELECT id FROM routes WHERE id=? FOR UPDATE");
        $current->execute([$routeId]);
        if (!$current->fetch()) {
            throw new RuntimeException('not_found');
        }
        $activeTrip = $pdo->prepare(
            "SELECT id FROM trips WHERE route_id=? AND trip_status='ongoing' LIMIT 1"
        );
        $activeTrip->execute([$routeId]);
        if ($activeTrip->fetch()) {
            throw new RuntimeException('in_use');
        }
        if ($status === 'inactive') {
            $scheduledTrip = $pdo->prepare(
                "SELECT id FROM trips WHERE route_id=? AND trip_status='scheduled' LIMIT 1"
            );
            $scheduledTrip->execute([$routeId]);
            if ($scheduledTrip->fetch()) {
                throw new RuntimeException('in_use');
            }
        }
    }

    $duplicate = $pdo->prepare(
        "SELECT id FROM routes WHERE route_code=? AND (? IS NULL OR id<>?) LIMIT 1"
    );
    $duplicate->execute([$code, $action === 'update' ? $routeId : null, $routeId]);
    if ($duplicate->fetch()) {
        throw new RuntimeException('duplicate');
    }
    if ($vehicleId !== null) {
        $vehicleStmt = $pdo->prepare("SELECT id FROM vehicles WHERE id=? AND status='active'");
        $vehicleStmt->execute([$vehicleId]);
        if (!$vehicleStmt->fetch()) {
            throw new RuntimeException('invalid_vehicle');
        }
    }

    $start = $stopNames[0];
    $end = $stopNames[count($stopNames) - 1];
    if ($action === 'create') {
        $insert = $pdo->prepare(
            "INSERT INTO routes
             (route_code, route_name, start_location, end_location, distance_km, estimated_minutes, fare, status)
             VALUES (?, ?, ?, ?, ?, ?, NULL, ?)"
        );
        $insert->execute([$code, $name, $start, $end, $distance, $minutes, $status]);
        $routeId = (int)$pdo->lastInsertId();
    } else {
        $pdo->prepare(
            "UPDATE routes
             SET route_code=?, route_name=?, start_location=?, end_location=?,
                 distance_km=?, estimated_minutes=?, status=?
             WHERE id=?"
        )->execute([$code, $name, $start, $end, $distance, $minutes, $status, $routeId]);
        $pdo->prepare("DELETE FROM route_stops WHERE route_id=?")->execute([$routeId]);
    }

    $stopInsert = $pdo->prepare(
        "INSERT INTO route_stops (route_id, stop_name, stop_order, arrival_time) VALUES (?, ?, ?, NULL)"
    );
    foreach ($stopNames as $index => $stopName) {
        $stopInsert->execute([$routeId, $stopName, $index + 1]);
    }
    if ($vehicleId !== null) {
        $pdo->prepare("UPDATE vehicles SET route_id=? WHERE id=?")->execute([$routeId, $vehicleId]);
    }
    log_admin_activity($pdo, 'route_' . ($action === 'create' ? 'created' : 'updated'), 'Route ID ' . $routeId);
    $pdo->commit();
    header('Location: adminroutes.php?saved=' . ($action === 'create' ? '1' : 'updated'));
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: adminroutes.php?error=' . urlencode($e->getMessage()));
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    header('Location: adminroutes.php?error=save');
}
