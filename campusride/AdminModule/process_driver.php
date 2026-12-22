<?php
require_once __DIR__ . '/adminincludes/adminfunctions.php';
require_admin_post();
require_once __DIR__ . '/../config/database.php';

$action = $_POST['action'] ?? 'create';
$driverId = filter_var($_POST['driver_id'] ?? '', FILTER_VALIDATE_INT);

try {
    if ($action === 'deactivate') {
        if (!$driverId || $driverId < 1) {
            throw new RuntimeException('invalid');
        }

        $pdo->beginTransaction();
        $ongoingTrip = $pdo->prepare(
            "SELECT id FROM trips WHERE driver_id=? AND trip_status IN ('scheduled','ongoing') LIMIT 1"
        );
        $ongoingTrip->execute([$driverId]);
        if ($ongoingTrip->fetch()) {
            throw new RuntimeException('in_use');
        }

        $deactivate = $pdo->prepare(
            "UPDATE drivers SET availability='unavailable' WHERE id=?"
        );
        $deactivate->execute([$driverId]);
        if ($deactivate->rowCount() === 0) {
            $exists = $pdo->prepare("SELECT id FROM drivers WHERE id=?");
            $exists->execute([$driverId]);
            if (!$exists->fetch()) {
                throw new RuntimeException('not_found');
            }
        }
        log_admin_activity($pdo, 'driver_deactivated', 'Driver ID ' . $driverId);
        $pdo->commit();
        header('Location: drivers.php?saved=deactivated');
        exit;
    }

    if (!in_array($action, ['create', 'update'], true)) {
        throw new RuntimeException('invalid');
    }

    $name = trim($_POST['driver_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone_number'] ?? '');
    $password = $_POST['password'] ?? '';
    $license = trim($_POST['license_number'] ?? '');
    $experience = filter_var($_POST['experience_years'] ?? '', FILTER_VALIDATE_INT);
    $vehicleInput = trim($_POST['assigned_vehicle'] ?? '');
    $vehicleId = $vehicleInput === '' ? null : filter_var($vehicleInput, FILTER_VALIDATE_INT);
    $availability = strtolower(trim($_POST['status'] ?? 'available'));
    $allowed = ['available', 'on_trip', 'unavailable'];

    if (
        $name === '' || $email === '' || $phone === '' || $license === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        !preg_match('/^[0-9]{10}$/', $phone) ||
        ($experience !== false && $experience < 0) ||
        ($vehicleInput !== '' && ($vehicleId === false || $vehicleId < 1)) ||
        !in_array($availability, $allowed, true) ||
        ($action === 'create' && (strlen($password) < 8)) ||
        ($action === 'update' && $password !== '' && strlen($password) < 8) ||
        ($action === 'update' && (!$driverId || $driverId < 1))
    ) {
        throw new RuntimeException('invalid');
    }

    $pdo->beginTransaction();

    if ($action === 'update') {
        $current = $pdo->prepare(
            "SELECT d.id, d.user_id FROM drivers d WHERE d.id=? FOR UPDATE"
        );
        $current->execute([$driverId]);
        $driver = $current->fetch(PDO::FETCH_ASSOC);
        if (!$driver) {
            throw new RuntimeException('not_found');
        }
        $userId = (int)$driver['user_id'];
        if ($userId < 1) {
            throw new RuntimeException('unlinked_account');
        }
        $activeTrip = $pdo->prepare(
            "SELECT trip_status FROM trips
             WHERE driver_id=? AND trip_status IN ('scheduled','ongoing') LIMIT 1"
        );
        $activeTrip->execute([$driverId]);
        $driverTripStatus = $activeTrip->fetchColumn();
        if (
            ($driverTripStatus === 'scheduled' && $availability !== 'available') ||
            ($driverTripStatus === 'ongoing' && $availability !== 'on_trip')
        ) {
            throw new RuntimeException('in_use');
        }

        $duplicateEmail = $pdo->prepare(
            "SELECT id FROM campusride_users WHERE email=? AND id<>? LIMIT 1"
        );
        $duplicateEmail->execute([$email, $userId]);
        if ($duplicateEmail->fetch()) {
            throw new RuntimeException('duplicate_email');
        }
        $duplicateLicense = $pdo->prepare(
            "SELECT id FROM drivers WHERE license_number=? AND id<>? LIMIT 1"
        );
        $duplicateLicense->execute([$license, $driverId]);
        if ($duplicateLicense->fetch()) {
            throw new RuntimeException('duplicate_license');
        }

        if ($vehicleId !== null) {
            $availableVehicle = $pdo->prepare(
                "SELECT id FROM vehicles WHERE id=? AND (driver_id IS NULL OR driver_id=?)"
            );
            $availableVehicle->execute([$vehicleId, $driverId]);
            if (!$availableVehicle->fetch()) {
                throw new RuntimeException('vehicle_unavailable');
            }
        }
        if ($availability === 'unavailable') {
            $activeTrip = $pdo->prepare(
                "SELECT id FROM trips WHERE driver_id=? AND trip_status IN ('scheduled','ongoing') LIMIT 1"
            );
            $activeTrip->execute([$driverId]);
            if ($activeTrip->fetch()) {
                throw new RuntimeException('in_use');
            }
        }

        $userUpdateSql = "UPDATE campusride_users SET full_name=?, email=?, phone=?";
        $userValues = [$name, $email, $phone];
        if ($password !== '') {
            $userUpdateSql .= ", password=?";
            $userValues[] = password_hash($password, PASSWORD_DEFAULT);
        }
        $userUpdateSql .= " WHERE id=?";
        $userValues[] = $userId;
        $pdo->prepare($userUpdateSql)->execute($userValues);

        $pdo->prepare(
            "UPDATE drivers SET license_number=?, experience_years=?, availability=? WHERE id=?"
        )->execute([
            $license,
            $experience === false ? null : $experience,
            $availability,
            $driverId
        ]);
        if ($vehicleId !== null) {
            $pdo->prepare("UPDATE vehicles SET driver_id=? WHERE id=?")
                ->execute([$driverId, $vehicleId]);
        }
        log_admin_activity($pdo, 'driver_updated', 'Driver ID ' . $driverId);
    } else {
        $duplicateEmail = $pdo->prepare(
            "SELECT id FROM campusride_users WHERE email=? LIMIT 1"
        );
        $duplicateEmail->execute([$email]);
        if ($duplicateEmail->fetch()) {
            throw new RuntimeException('duplicate_email');
        }
        $duplicateLicense = $pdo->prepare(
            "SELECT id FROM drivers WHERE license_number=? LIMIT 1"
        );
        $duplicateLicense->execute([$license]);
        if ($duplicateLicense->fetch()) {
            throw new RuntimeException('duplicate_license');
        }
        if ($vehicleId !== null) {
            $availableVehicle = $pdo->prepare(
                "SELECT id FROM vehicles WHERE id=? AND driver_id IS NULL"
            );
            $availableVehicle->execute([$vehicleId]);
            if (!$availableVehicle->fetch()) {
                throw new RuntimeException('vehicle_unavailable');
            }
        }

        $userInsert = $pdo->prepare(
            "INSERT INTO campusride_users (full_name,email,phone,password) VALUES (?, ?, ?, ?)"
        );
        $userInsert->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int)$pdo->lastInsertId();

        $insert = $pdo->prepare(
            "INSERT INTO drivers (user_id, license_number, experience_years, availability)
             VALUES (?, ?, ?, ?)"
        );
        $insert->execute([
            $userId,
            $license,
            $experience === false ? null : $experience,
            $availability
        ]);
        $driverId = (int)$pdo->lastInsertId();
        if ($vehicleId !== null) {
            $pdo->prepare("UPDATE vehicles SET driver_id=? WHERE id=?")
                ->execute([$driverId, $vehicleId]);
        }
        log_admin_activity($pdo, 'driver_created', 'Driver ID ' . $driverId);
    }

    $pdo->commit();
    header('Location: drivers.php?saved=' . ($action === 'create' ? '1' : 'updated'));
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: drivers.php?error=' . urlencode($e->getMessage()));
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    header('Location: drivers.php?error=save');
}
