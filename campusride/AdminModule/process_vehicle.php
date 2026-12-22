<?php
require_once __DIR__ . '/adminincludes/adminfunctions.php';
require_admin_post();
require_once __DIR__ . '/../config/database.php';

$action = $_POST['action'] ?? 'create';
$vehicleId = filter_var($_POST['vehicle_id'] ?? '', FILTER_VALIDATE_INT);

try {
    if (in_array($action, ['activate', 'deactivate'], true)) {
        if (!$vehicleId || $vehicleId < 1) {
            throw new RuntimeException('invalid');
        }
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            "SELECT id,
                    EXISTS(SELECT 1 FROM trips t WHERE t.vehicle_id=vehicles.id AND t.trip_status IN ('scheduled','ongoing')) AS has_trip,
                    EXISTS(SELECT 1 FROM maintenance_records m WHERE m.vehicle_id=vehicles.id AND m.status='in_progress') AS has_maintenance
             FROM vehicles WHERE id=? FOR UPDATE"
        );
        $stmt->execute([$vehicleId]);
        $vehicle = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$vehicle) {
            throw new RuntimeException('not_found');
        }
        if ($vehicle['has_trip'] || $vehicle['has_maintenance']) {
            throw new RuntimeException('in_use');
        }
        $targetStatus = $action === 'activate' ? 'active' : 'inactive';
        $pdo->prepare("UPDATE vehicles SET status=? WHERE id=?")->execute([$targetStatus, $vehicleId]);
        log_admin_activity($pdo, 'vehicle_' . $action . 'd', 'Vehicle ID ' . $vehicleId);
        $pdo->commit();
        header('Location: adminvehicles.php?saved=' . $action . 'd');
        exit;
    }

    if (!in_array($action, ['create', 'update'], true)) {
        throw new RuntimeException('invalid');
    }

    $number = trim($_POST['vehicle_number'] ?? '');
    $name = trim($_POST['vehicle_name'] ?? '');
    $registration = trim($_POST['registration_number'] ?? '');
    $type = strtolower(trim($_POST['vehicle_type'] ?? ''));
    $capacity = filter_var($_POST['capacity'] ?? '', FILTER_VALIDATE_INT);
    $routeInput = trim($_POST['route_id'] ?? '');
    $driverInput = trim($_POST['driver_id'] ?? '');
    $routeId = $routeInput === '' ? null : filter_var($routeInput, FILTER_VALIDATE_INT);
    $driverId = $driverInput === '' ? null : filter_var($driverInput, FILTER_VALIDATE_INT);
    $status = strtolower(trim($_POST['vehicle_status'] ?? 'active'));
    $model = trim($_POST['model'] ?? '');
    $fuelType = trim($_POST['fuel_type'] ?? '');

    if (
        $number === '' || $registration === '' || $capacity === false || $capacity < 1 ||
        !in_array($type, ['bus', 'van', 'car', 'other'], true) ||
        !in_array($status, ['active', 'inactive', 'maintenance'], true) ||
        ($routeInput !== '' && ($routeId === false || $routeId < 1)) ||
        ($driverInput !== '' && ($driverId === false || $driverId < 1)) ||
        ($action === 'update' && (!$vehicleId || $vehicleId < 1))
    ) {
        throw new RuntimeException('invalid');
    }

    $pdo->beginTransaction();
    $currentDriverId = null;
    if ($action === 'update') {
        $currentStmt = $pdo->prepare(
            "SELECT driver_id,
                    EXISTS(SELECT 1 FROM trips t WHERE t.vehicle_id=vehicles.id AND t.trip_status IN ('scheduled','ongoing')) AS has_trip,
                    EXISTS(SELECT 1 FROM maintenance_records m WHERE m.vehicle_id=vehicles.id AND m.status='in_progress') AS has_maintenance
             FROM vehicles WHERE id=? FOR UPDATE"
        );
        $currentStmt->execute([$vehicleId]);
        $current = $currentStmt->fetch(PDO::FETCH_ASSOC);
        if (!$current) {
            throw new RuntimeException('not_found');
        }
        if ($current['has_trip']) {
            throw new RuntimeException('in_use');
        }
        if ($current['has_maintenance'] && $status !== 'maintenance') {
            throw new RuntimeException('in_use');
        }
        $currentDriverId = $current['driver_id'] !== null ? (int)$current['driver_id'] : null;
    }

    $duplicate = $pdo->prepare(
        "SELECT id FROM vehicles WHERE (vehicle_number=? OR registration_number=?)
         AND (? IS NULL OR id<>?) LIMIT 1"
    );
    $duplicate->execute([$number, $registration, $action === 'update' ? $vehicleId : null, $vehicleId]);
    if ($duplicate->fetch()) {
        throw new RuntimeException('duplicate');
    }

    if ($routeId !== null) {
        $routeExists = $pdo->prepare("SELECT id FROM routes WHERE id=?");
        $routeExists->execute([$routeId]);
        if (!$routeExists->fetch()) {
            throw new RuntimeException('invalid_route');
        }
    }
    if ($driverId !== null) {
        $driverCheck = $pdo->prepare(
            "SELECT id FROM drivers
             WHERE id=? AND (availability='available' OR id=?)"
        );
        $driverCheck->execute([$driverId, $currentDriverId]);
        if (!$driverCheck->fetch()) {
            throw new RuntimeException('invalid_driver');
        }
    }

    if ($action === 'create') {
        $insert = $pdo->prepare(
            "INSERT INTO vehicles
             (vehicle_number, vehicle_name, model, vehicle_type, fuel_type, registration_number,
              capacity, route_id, driver_id, image, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?)"
        );
        $insert->execute([
            $number, $name !== '' ? $name : $number, $model ?: null, $type,
            $fuelType ?: null, $registration, $capacity, $routeId, $driverId, $status
        ]);
        $vehicleId = (int)$pdo->lastInsertId();
    } else {
        $update = $pdo->prepare(
            "UPDATE vehicles
             SET vehicle_number=?, vehicle_name=?, model=?, vehicle_type=?, fuel_type=?,
                 registration_number=?, capacity=?, route_id=?, driver_id=?, status=?
             WHERE id=?"
        );
        $update->execute([
            $number, $name !== '' ? $name : $number, $model ?: null, $type,
            $fuelType ?: null, $registration, $capacity, $routeId, $driverId, $status, $vehicleId
        ]);
    }

    log_admin_activity($pdo, 'vehicle_' . ($action === 'create' ? 'created' : 'updated'), 'Vehicle ID ' . $vehicleId);
    $pdo->commit();
    header('Location: adminvehicles.php?saved=' . ($action === 'create' ? '1' : 'updated'));
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: adminvehicles.php?error=' . urlencode($e->getMessage()));
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    header('Location: adminvehicles.php?error=save');
}
