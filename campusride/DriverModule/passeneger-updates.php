<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

$pageTitle = "Passenger Updates";

$totalCapacity = 0;
$boardedPassengers = 0;
$availableSeats = $totalCapacity - $boardedPassengers;
$passengers = [];

if (!isset($_SESSION['driver_id'])) {
    header('Location: driver-login.php');
    exit;
}

try {
    require_once __DIR__ . '/../config/database.php';
    $stmt = $pdo->prepare(
        "SELECT v.id AS vehicle_id, v.capacity, r.id AS route_id
         FROM drivers d
         LEFT JOIN vehicles v ON v.driver_id = d.id
         LEFT JOIN routes r ON r.id = v.route_id
         WHERE d.id = ? LIMIT 1"
    );
    $stmt->execute([(int)$_SESSION['driver_id']]);
    $assignment = $stmt->fetch();
    if ($assignment) {
        $totalCapacity = (int)($assignment['capacity'] ?: 0);
        if ($assignment['route_id']) {
            $tripPassengerStmt = $pdo->prepare(
                "SELECT COALESCE(passenger_count,0)
                 FROM trips
                 WHERE vehicle_id = ? AND route_id = ? AND trip_date = CURDATE()
                   AND trip_status IN ('scheduled','ongoing')
                 ORDER BY CASE WHEN trip_status='ongoing' THEN 0 ELSE 1 END, id DESC
                 LIMIT 1"
            );
            $tripPassengerStmt->execute([
                (int)$assignment['vehicle_id'],
                (int)$assignment['route_id']
            ]);
            $boardedPassengers = (int)$tripPassengerStmt->fetchColumn();
        }
    }
    $availableSeats = max(0, $totalCapacity - $boardedPassengers);
} catch (PDOException $e) {
    error_log($e->getMessage());
}

$occupancy = $totalCapacity > 0
    ? round(($boardedPassengers / $totalCapacity) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="driver.css">
</head>

<body>

<?php include __DIR__ . '/DriverIncludes/driversidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Passenger Updates</h1>
        <p>Monitor passenger boarding and bus occupancy.</p>
    </div>

    <div class="passenger-summary">

        <div class="passenger-card">
            <i class="fa-solid fa-users"></i>
            <p>Passengers Recorded</p>
            <h2><?php echo $boardedPassengers; ?></h2>
        </div>

        <div class="passenger-card">
            <i class="fa-solid fa-chair"></i>
            <p>Remaining Capacity</p>
            <h2><?php echo $availableSeats; ?></h2>
        </div>

        <div class="passenger-card">
            <i class="fa-solid fa-bus"></i>
            <p>Total Capacity</p>
            <h2><?php echo $totalCapacity; ?></h2>
        </div>

    </div>

    <div class="passenger-section">

        <h2>Bus Occupancy</h2>

        <h3>
            <?php echo $boardedPassengers; ?> /
            <?php echo $totalCapacity; ?> Passenger Capacity
        </h3>

        <div class="progress-container">
            <div class="progress-bar"></div>
        </div>

        <p><?php echo $occupancy; ?>% Occupied</p>

    </div>

    <div class="passenger-section">

        <h2>Stop-wise Boarding Details</h2>

        <div class="table-wrapper">

            <table class="passenger-table">

                <thead>
                    <tr>
                        <th>Pickup Stop</th>
                        <th>Boarded</th>
                        <th>Expected</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($passengers as $passenger): ?>

                    <tr>
                        <td>
                            <?php echo htmlspecialchars($passenger['stop']); ?>
                        </td>

                        <td>
                            <?php echo $passenger['boarded']; ?>
                        </td>

                        <td>
                            <?php echo $passenger['expected']; ?>
                        </td>

                        <td>
                            <?php
                            echo $passenger['boarded'] >= $passenger['expected']
                                ? 'Boarding Complete'
                                : 'Boarding Pending';
                            ?>
                        </td>
                    </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

</body>
</html>