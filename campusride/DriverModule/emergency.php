<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['driver_id'])) {
    header('Location: driver-login.php');
    exit;
}

date_default_timezone_set('Asia/Kolkata');

$pageTitle = "Emergency SOS";
$successMessage = "";
$errorMessage = "";

$emergencyTypes = [
    "Accident",
    "Medical Emergency",
    "Vehicle Breakdown",
    "Fire",
    "Passenger Safety Issue",
    "Other"
];

if (!isset($_SESSION['sos_alerts'])) {
    $_SESSION['sos_alerts'] = [];
}

if (empty($_SESSION['sos_csrf'])) {
    $_SESSION['sos_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['sos_csrf'], $token)) {
        $errorMessage = "Invalid request. Please refresh the page.";

    } else {

        $type = trim($_POST['emergency_type'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $latitude = trim($_POST['latitude'] ?? '');
        $longitude = trim($_POST['longitude'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if (!in_array($type, $emergencyTypes, true)) {
            $errorMessage = "Please select an emergency type.";

        } elseif (
            $location === '' ||
            strlen($location) > 200 ||
            strlen($description) > 1000
        ) {
            $errorMessage = "Please enter valid location and description details.";

        } elseif (
            ($latitude !== '' && (!is_numeric($latitude) || (float)$latitude < -90 || (float)$latitude > 90)) ||
            ($longitude !== '' && (!is_numeric($longitude) || (float)$longitude < -180 || (float)$longitude > 180)) ||
            (($latitude === '') !== ($longitude === ''))
        ) {
            $errorMessage = "Invalid GPS coordinates.";

        } else {

            $_SESSION['sos_alerts'][] = [
                "type" => $type,
                "location" => $location,
                "latitude" => $latitude,
                "longitude" => $longitude,
                "description" => $description,
                "time" => date("d M Y, h:i A")
            ];

            $successMessage = "Emergency alert recorded successfully.";
            $_SESSION['sos_csrf'] = bin2hex(random_bytes(32));
        }
    }
}

$sosAlerts = array_reverse($_SESSION['sos_alerts']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="stylesheet" href="driver.css">
</head>

<body>

<?php include __DIR__ . '/DriverIncludes/driversidebar.php'; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Emergency SOS</h1>
        <p>Report an emergency to the transport management team.</p>
    </div>

    <?php if ($successMessage): ?>
        <div class="success-message">
            <?php echo htmlspecialchars($successMessage); ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <div class="sos-container">

        <div class="sos-form-card">

            <div class="sos-heading">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div>
                    <h2>Send Emergency Alert</h2>
                    <p>Provide the details of the emergency.</p>
                </div>
            </div>

            <form method="POST" action="emergency.php">

                <input type="hidden" name="csrf_token"
                       value="<?php echo htmlspecialchars($_SESSION['sos_csrf']); ?>">

                <input type="hidden" name="latitude" id="latitude">
                <input type="hidden" name="longitude" id="longitude">

                <div class="form-group">
                    <label>Emergency Type</label>

                    <select name="emergency_type" required>
                        <option value="">Select emergency type</option>

                        <?php foreach ($emergencyTypes as $type): ?>
                            <option value="<?php echo htmlspecialchars($type); ?>">
                                <?php echo htmlspecialchars($type); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Current Location</label>

                    <input type="text"
                           name="location"
                           id="location"
                           placeholder="Enter current location"
                           required>
                </div>

                <button type="button" class="sos-location-btn"
                        onclick="getEmergencyLocation()">
                    <i class="fa-solid fa-location-crosshairs"></i>
                    Get Current Location
                </button>

                <p id="gpsStatus" class="sos-gps-status">
                    GPS location not captured.
                </p>

                <div class="form-group">
                    <label>Description</label>

                    <textarea name="description"
                              rows="4"
                              maxlength="1000"
                              placeholder="Describe the emergency..."></textarea>
                </div>

                <button type="submit" class="sos-main-btn"
                        onclick="return confirm('Confirm submitting this emergency alert?');">
                    <i class="fa-solid fa-bell"></i>
                    SEND SOS ALERT
                </button>

            </form>

            <p class="sos-disclaimer">
                For immediate danger, contact emergency services directly.
                This demo form does not automatically notify anyone.
            </p>

        </div>

    </div>

    <!-- Alert History -->
    <div class="sos-history-section">

        <h2>Recent Emergency Alerts</h2>

        <?php if (empty($sosAlerts)): ?>

            <p class="sos-empty">No emergency alerts submitted yet.</p>

        <?php else: ?>

            <div class="sos-table-wrapper">

                <table class="sos-table">

                    <thead>
                        <tr>
                            <th>Emergency Type</th>
                            <th>Location</th>
                            <th>Description</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($sosAlerts as $alert): ?>

                        <tr>
                            <td><?php echo htmlspecialchars($alert['type']); ?></td>
                            <td><?php echo htmlspecialchars($alert['location']); ?></td>
                            <td><?php echo htmlspecialchars($alert['description'] ?: 'Not provided'); ?></td>
                            <td><?php echo htmlspecialchars($alert['time']); ?></td>
                        </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </div>

</main>

<script>
function getEmergencyLocation() {

    const status = document.getElementById("gpsStatus");

    if (!navigator.geolocation) {
        status.textContent = "GPS is not supported by this browser.";
        return;
    }

    status.textContent = "Getting current location...";

    navigator.geolocation.getCurrentPosition(

        function(position) {

            const lat = position.coords.latitude;
            const lng = position.coords.longitude;

            document.getElementById("latitude").value = lat;
            document.getElementById("longitude").value = lng;

            document.getElementById("location").value =
                "GPS: " + lat.toFixed(6) + ", " + lng.toFixed(6);

            status.textContent = "Location captured successfully.";
        },

        function() {
            status.textContent =
                "Location unavailable. Please enter it manually.";
        },

        {
            enableHighAccuracy: true,
            timeout: 10000
        }
    );
}
</script>

</body>
</html>