<?php
require_once __DIR__ . '/adminincludes/adminfunctions.php';
require_admin_post();
require_once __DIR__ . '/../config/database.php';

$action = $_POST['action'] ?? 'create';

try {
    if ($action === 'update') {
        $maintenanceId = filter_var($_POST['maintenance_id'] ?? '', FILTER_VALIDATE_INT);
        $status = strtolower(str_replace(' ', '_', trim($_POST['status'] ?? '')));
        if (!$maintenanceId || $maintenanceId < 1 || !in_array($status, ['scheduled', 'in_progress', 'completed'], true)) {
            throw new RuntimeException('invalid');
        }

        $pdo->beginTransaction();
        $recordStmt = $pdo->prepare(
            "SELECT id, vehicle_id FROM maintenance_records WHERE id=? FOR UPDATE"
        );
        $recordStmt->execute([$maintenanceId]);
        $record = $recordStmt->fetch(PDO::FETCH_ASSOC);
        if (!$record) {
            throw new RuntimeException('not_found');
        }
        $pdo->prepare("UPDATE maintenance_records SET status=? WHERE id=?")
            ->execute([$status, $maintenanceId]);

        if ($status === 'in_progress') {
            $pdo->prepare("UPDATE vehicles SET status='maintenance' WHERE id=?")
                ->execute([$record['vehicle_id']]);
        } else {
            $otherInProgress = $pdo->prepare(
                "SELECT id FROM maintenance_records
                 WHERE vehicle_id=? AND status='in_progress' AND id<>? LIMIT 1"
            );
            $otherInProgress->execute([$record['vehicle_id'], $maintenanceId]);
            if (!$otherInProgress->fetch()) {
                $pdo->prepare("UPDATE vehicles SET status='active' WHERE id=? AND status='maintenance'")
                    ->execute([$record['vehicle_id']]);
            }
        }
        log_admin_activity($pdo, 'maintenance_' . $status, 'Maintenance record ID ' . $maintenanceId);
        $pdo->commit();
        header('Location: maintenance.php?saved=updated');
        exit;
    }

    if ($action !== 'create') {
        throw new RuntimeException('invalid');
    }

    $vehicleId = filter_var($_POST['vehicle_id'] ?? '', FILTER_VALIDATE_INT);
    $type = trim($_POST['service_type'] ?? '');
    $date = trim($_POST['service_date'] ?? '');
    $odometer = filter_var($_POST['odometer'] ?? '', FILTER_VALIDATE_INT);
    $cost = filter_var($_POST['est_cost'] ?? '', FILTER_VALIDATE_FLOAT);
    $notes = trim($_POST['notes'] ?? '');
    $status = strtolower(str_replace(' ', '_', trim($_POST['status'] ?? 'scheduled')));
    $dateValue = DateTime::createFromFormat('!Y-m-d', $date);

    if (
        !$vehicleId || $vehicleId < 1 || $type === '' || $odometer === false || $odometer < 0 ||
        $cost === false || $cost < 0 || !$dateValue || $dateValue->format('Y-m-d') !== $date ||
        !in_array($status, ['scheduled', 'in_progress', 'completed'], true)
    ) {
        throw new RuntimeException('invalid');
    }

    $pdo->beginTransaction();
    $vehicleStmt = $pdo->prepare(
        "SELECT id FROM vehicles WHERE id=? AND status IN ('active','maintenance') FOR UPDATE"
    );
    $vehicleStmt->execute([$vehicleId]);
    if (!$vehicleStmt->fetch()) {
        throw new RuntimeException('vehicle_unavailable');
    }
    $insert = $pdo->prepare(
        "INSERT INTO maintenance_records
         (vehicle_id, maintenance_type, description, maintenance_date, odometer, cost, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $insert->execute([
        $vehicleId, $type, $notes !== '' ? $notes : null,
        $date, $odometer, $cost, $status
    ]);
    $maintenanceId = (int)$pdo->lastInsertId();
    if ($status === 'in_progress') {
        $pdo->prepare("UPDATE vehicles SET status='maintenance' WHERE id=?")->execute([$vehicleId]);
    } elseif ($status === 'completed') {
        $otherInProgress = $pdo->prepare(
            "SELECT id FROM maintenance_records WHERE vehicle_id=? AND status='in_progress' LIMIT 1"
        );
        $otherInProgress->execute([$vehicleId]);
        if (!$otherInProgress->fetch()) {
            $pdo->prepare("UPDATE vehicles SET status='active' WHERE id=? AND status='maintenance'")
                ->execute([$vehicleId]);
        }
    }
    log_admin_activity($pdo, 'maintenance_created', 'Maintenance record ID ' . $maintenanceId);
    $pdo->commit();
    header('Location: maintenance.php?saved=1');
} catch (RuntimeException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: maintenance.php?error=' . urlencode($e->getMessage()));
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    header('Location: maintenance.php?error=save');
}
