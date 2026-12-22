<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['driver_id'])) {
    header('Location: driver-login.php');
    exit;
}

$pageTitle = "My Bus & Route";
$busNumber = 'Not assigned';
$busModel = 'Not available';
$registrationNumber = 'Not available';
$capacity = 0;
$passengers = 0;
$availableSeats = 0;
$occupancy = 0;
$routeName = 'Not assigned';
$stops = [];

try {
    require_once __DIR__ . '/../config/database.php';
    $stmt = $pdo->prepare(
        "SELECT v.id AS vehicle_id, v.vehicle_number, v.vehicle_name,
                v.registration_number, v.capacity,
                r.id AS route_id, r.route_name
         FROM drivers d
         LEFT JOIN vehicles v ON v.driver_id = d.id
         LEFT JOIN routes r ON r.id = v.route_id
         WHERE d.id = ?
         LIMIT 1"
    );
    $stmt->execute([(int)$_SESSION['driver_id']]);
    $assignment = $stmt->fetch();
    if ($assignment) {
        $busNumber = $assignment['vehicle_number'] ?: 'Not assigned';
        $busModel = $assignment['vehicle_name'] ?: 'Not available';
        $registrationNumber = $assignment['registration_number'] ?: 'Not available';
        $capacity = (int)($assignment['capacity'] ?: 0);
        $routeName = $assignment['route_name'] ?: 'Not assigned';
        if ($assignment['route_id']) {
            $stopStmt = $pdo->prepare(
                "SELECT stop_name FROM route_stops
                 WHERE route_id = ?
                 ORDER BY stop_order ASC, id ASC"
            );
            $stopStmt->execute([(int)$assignment['route_id']]);
            $stops = $stopStmt->fetchAll();
            $passengerStmt = $pdo->prepare(
                "SELECT COALESCE(passenger_count,0)
                 FROM trips
                 WHERE vehicle_id = ? AND route_id = ? AND trip_date = CURDATE()
                   AND trip_status IN ('scheduled','ongoing')
                 ORDER BY CASE WHEN trip_status='ongoing' THEN 0 ELSE 1 END, id DESC
                 LIMIT 1"
            );
            $passengerStmt->execute([
                (int)$assignment['vehicle_id'],
                (int)$assignment['route_id']
            ]);
            $passengers = (int)$passengerStmt->fetchColumn();
        }
        $availableSeats = max(0, $capacity - $passengers);
    }
    $occupancy = $capacity > 0
        ? round(($passengers / $capacity) * 100)
        : 0;
} catch (PDOException $e) {
    error_log($e->getMessage());
}

include __DIR__ . '/DriverIncludes/driverheader.php';
?>
<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="driver.css">


<main class="main-content">

    <div class="page-heading">
        <div>
            <h1>My Bus & Route</h1>
            <p>View your assigned bus and route information.</p>
        </div>
        <span class="status-badge">Assigned</span>
    </div>

    <!-- Bus Information -->
    <section class="dashboard-card">
        <h2><i class="fa-solid fa-bus"></i> Bus Information</h2>

        <div class="bus-info-grid">

            <div class="info-box">
                <i class="fa-solid fa-bus-simple"></i>
                <div>
                    <p>Bus Number</p>
                    <h3><?php echo htmlspecialchars($busNumber); ?></h3>
                </div>
            </div>

            <div class="info-box">
                <i class="fa-solid fa-car"></i>
                <div>
                    <p>Bus Model</p>
                    <h3><?php echo htmlspecialchars($busModel); ?></h3>
                </div>
            </div>

            <div class="info-box">
                <i class="fa-solid fa-id-card"></i>
                <div>
                    <p>Registration Number</p>
                    <h3><?php echo htmlspecialchars($registrationNumber); ?></h3>
                </div>
            </div>

            <div class="info-box">
                <i class="fa-solid fa-chair"></i>
                <div>
                    <p>Total Capacity</p>
                    <h3><?php echo $capacity; ?> Seats</h3>
                </div>
            </div>

        </div>
    </section>

    <!-- Passenger Capacity -->
    <section class="dashboard-card">
        <h2><i class="fa-solid fa-users"></i> Passenger Capacity</h2>

        <div class="capacity-details">
            <div>
                <span>Passengers on Today's Trip</span>
                <h2><?php echo $passengers; ?></h2>
            </div>

            <div>
                <span>Remaining Capacity</span>
                <h2><?php echo $availableSeats; ?></h2>
            </div>

            <div>
                <span>Total Seats</span>
                <h2><?php echo $capacity; ?></h2>
            </div>
        </div>

        <div class="capacity-bar">
            <div class="capacity-filled"
                 style="width: <?php echo $occupancy; ?>%">
            </div>
        </div>

        <p class="capacity-text">
            <?php echo $occupancy; ?>% of capacity used
        </p>
    </section>

    <!-- Assigned Route -->
    <section class="dashboard-card">
        <h2><i class="fa-solid fa-route"></i> Assigned Route</h2>

        <div class="route-summary">
            <h3><?php echo htmlspecialchars($routeName); ?></h3>
            <p>Fixed route assigned to your bus</p>
        </div>

        <div class="route-direction">
            <div>
                <i class="fa-solid fa-location-dot"></i>
                <span>Palakonda</span>
            </div>

            <i class="fa-solid fa-arrow-right"></i>

            <div>
                <i class="fa-solid fa-flag-checkered"></i>
                <span>Tekkali</span>
            </div>
        </div>

        <h3 class="stops-heading">Route Stops</h3>

        <div class="route-timeline">

            <?php if (!$stops): ?>
                <p>No route stops available.</p>
            <?php else: ?>
            <?php foreach ($stops as $index => $stop): ?>

                <div class="route-stop">

                    <div class="timeline-marker">
                        <span></span>
                    </div>

                    <div class="stop-details">
                        <h4>
                            <?php echo htmlspecialchars($stop['stop_name']); ?>
                        </h4>

                        <p>
                            <?php echo $index === 0 ? 'Starting Point' : (($index === count($stops)-1) ? 'Final Destination' : 'Bus Stop'); ?>
                        </p>
                    </div>

                </div>

            <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </section>

    <!-- Both Directions -->
    <section class="dashboard-card">
        <h2><i class="fa-solid fa-arrows-left-right"></i> Route Directions</h2>

        <div class="direction-card">
            <div>
                <i class="fa-solid fa-location-dot"></i>
                <strong>Palakonda</strong>
            </div>
            <i class="fa-solid fa-arrow-right direction-arrow"></i>
            <div>
                <i class="fa-solid fa-flag-checkered"></i>
                <strong>Tekkali</strong>
            </div>
        </div>

        <div class="direction-card">
            <div>
                <i class="fa-solid fa-location-dot"></i>
                <strong>Tekkali</strong>
            </div>
            <i class="fa-solid fa-arrow-right direction-arrow"></i>
            <div>
                <i class="fa-solid fa-flag-checkered"></i>
                <strong>Palakonda</strong>
            </div>
        </div>

    </section>

</main>