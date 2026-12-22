<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['driver_id'])) {
    header('Location: driver-login.php');
    exit;
}

date_default_timezone_set('Asia/Kolkata');

$pageTitle = "Route Information";

$outwardStops = [];
$returnStops = [];
$assignedBus = 'Not assigned';
$startLocation = 'Not available';
$destination = 'Not available';

try {
    require_once __DIR__ . '/../config/database.php';
    $stmt = $pdo->prepare(
        "SELECT v.vehicle_number, r.id AS route_id, r.start_location, r.end_location
         FROM drivers d
         LEFT JOIN vehicles v ON v.driver_id = d.id
         LEFT JOIN routes r ON r.id = v.route_id
         WHERE d.id = ?
         LIMIT 1"
    );
    $stmt->execute([(int)$_SESSION['driver_id']]);
    $assignment = $stmt->fetch();
    if ($assignment) {
        $assignedBus = $assignment['vehicle_number'] ?: 'Not assigned';
        $startLocation = $assignment['start_location'] ?: 'Not available';
        $destination = $assignment['end_location'] ?: 'Not available';
        if ($assignment['route_id']) {
            $stopStmt = $pdo->prepare(
                "SELECT stop_name, arrival_time
                 FROM route_stops
                 WHERE route_id = ?
                 ORDER BY stop_order ASC, id ASC"
            );
            $stopStmt->execute([(int)$assignment['route_id']]);
            $outwardStops = $stopStmt->fetchAll();
            $returnStops = array_reverse($outwardStops);
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
}

?>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="driver.css">

<?php include __DIR__ . '/DriverIncludes/driversidebar.php'; ?>


<main class="main-content">

    <!-- Page Heading -->
    <section class="page-header">

        <h1>
            <i class="fa-solid fa-route"></i>
            Route Information
        </h1>

        <p>View your assigned bus route, stops and scheduled timings.</p>

    </section>


    <!-- Route Overview -->
    <section class="route-overview-grid">

        <div class="dashboard-card">

            <div class="route-icon">
                <i class="fa-solid fa-bus"></i>
            </div>

            <h3>Assigned Bus</h3>

            <h2><?= htmlspecialchars($assignedBus) ?></h2>

            <p>College Transportation</p>

        </div>


        <div class="dashboard-card">

            <div class="route-icon">
                <i class="fa-solid fa-location-dot"></i>
            </div>

            <h3>Starting Location</h3>

            <h2><?= htmlspecialchars($startLocation) ?></h2>

            <p>Outward Journey</p>

        </div>


        <div class="dashboard-card">

            <div class="route-icon">
                <i class="fa-solid fa-flag-checkered"></i>
            </div>

            <h3>Destination</h3>

            <h2><?= htmlspecialchars($destination) ?></h2>

            <p>College Location</p>

        </div>


        <div class="dashboard-card">

            <div class="route-icon">
                <i class="fa-solid fa-map"></i>
            </div>

            <h3>Total Stops</h3>

            <h2><?php echo count($outwardStops); ?></h2>

            <p>Including starting and final points</p>

        </div>

    </section>


    <!-- Direction Selection -->
    <section class="dashboard-card">

        <h2>
            <i class="fa-solid fa-arrows-left-right"></i>
            Select Journey Direction
        </h2>

        <p>Choose the direction to view the scheduled stops.</p>

        <div class="direction-tabs">

            <button
                type="button"
                class="direction-btn active"
                onclick="showDirection('outward', this)">

                <i class="fa-solid fa-arrow-right"></i>
                <?= htmlspecialchars($startLocation . ' → ' . $destination) ?>

            </button>


            <button
                type="button"
                class="direction-btn"
                onclick="showDirection('return', this)">

                <i class="fa-solid fa-arrow-left"></i>
                <?= htmlspecialchars($destination . ' → ' . $startLocation) ?>

            </button>

        </div>

    </section>


    <!-- Outward Route -->
    <section class="dashboard-card route-direction"
             id="outward">

        <h2>
            <i class="fa-solid fa-arrow-right"></i>
            Outward Journey
        </h2>

        <p><?= htmlspecialchars($startLocation . ' to ' . $destination) ?></p>


        <div class="route-information-timeline">

            <?php foreach ($outwardStops as $index => $stop): ?>

                <div class="route-stop">

                    <div class="stop-marker">

                        <?php if ($index === 0): ?>

                            <i class="fa-solid fa-play"></i>

                        <?php elseif ($index === count($outwardStops) - 1): ?>

                            <i class="fa-solid fa-flag-checkered"></i>

                        <?php else: ?>

                            <i class="fa-solid fa-location-dot"></i>

                        <?php endif; ?>

                    </div>


                    <div class="stop-content">

                        <div class="stop-heading">

                            <h3>
                                <?php echo htmlspecialchars($stop['stop_name']); ?>
                            </h3>

                            <span class="stop-time">
                                <?php echo $stop['arrival_time'] ? htmlspecialchars($stop['arrival_time']) : 'Time unavailable'; ?>
                            </span>

                        </div>

                        <p>
                            <?php echo $index === 0 ? 'Starting Point' : (($index === count($outwardStops)-1) ? 'Final Destination' : 'Bus Stop'); ?>
                        </p>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- Return Route -->
    <section class="dashboard-card route-direction"
             id="return"
             style="display:none;">

        <h2>
            <i class="fa-solid fa-arrow-left"></i>
            Return Journey
        </h2>

        <p><?= htmlspecialchars($destination . ' to ' . $startLocation) ?></p>


        <div class="route-information-timeline">

            <?php foreach ($returnStops as $index => $stop): ?>

                <div class="route-stop">

                    <div class="stop-marker">

                        <?php if ($index === 0): ?>

                            <i class="fa-solid fa-play"></i>

                        <?php elseif ($index === count($returnStops) - 1): ?>

                            <i class="fa-solid fa-flag-checkered"></i>

                        <?php else: ?>

                            <i class="fa-solid fa-location-dot"></i>

                        <?php endif; ?>

                    </div>


                    <div class="stop-content">

                        <div class="stop-heading">

                            <h3>
                                <?php echo htmlspecialchars($stop['stop_name']); ?>
                            </h3>

                            <span class="stop-time">
                                <?php echo $stop['arrival_time'] ? htmlspecialchars($stop['arrival_time']) : 'Time unavailable'; ?>
                            </span>

                        </div>

                        <p>
                            <?php echo $index === 0 ? 'Starting Point' : (($index === count($returnStops)-1) ? 'Final Destination' : 'Bus Stop'); ?>
                        </p>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </section>


    <!-- Driver Instructions -->
    <section class="dashboard-card">

        <h2>
            <i class="fa-solid fa-circle-info"></i>
            Driver Instructions
        </h2>

        <div class="route-instructions">

            <p>
                <i class="fa-solid fa-check-circle"></i>
                Start your trip from the assigned starting point.
            </p>

            <p>
                <i class="fa-solid fa-check-circle"></i>
                Follow the scheduled route and stop locations.
            </p>

            <p>
                <i class="fa-solid fa-check-circle"></i>
                Students can follow the bus when live tracking is active.
            </p>

            <p>
                <i class="fa-solid fa-check-circle"></i>
                End your trip after reaching the final destination and dropping all passengers.
            </p>

        </div>

    </section>

</main>


<script>

// =====================================
// CHANGE ROUTE DIRECTION
// =====================================

function showDirection(direction, clickedButton) {

    // Hide both route sections
    document.getElementById("outward").style.display = "none";

    document.getElementById("return").style.display = "none";

    // Display selected route
    document.getElementById(direction).style.display = "block";

    // Remove active class from all buttons
    const buttons = document.querySelectorAll(".direction-btn");

    buttons.forEach(button => {
        button.classList.remove("active");
    });

    // Activate selected button
    clickedButton.classList.add("active");

}

</script>