<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['driver_id'])) {
    header('Location: driver-login.php');
    exit;
}

date_default_timezone_set('Asia/Kolkata');

// Page title
$pageTitle = "Driver Dashboard";

// Get driver name from login session
$driverName = $_SESSION['driver_name'] ?? 'Driver';

// Dynamic greeting
$hour = (int) date('H');

if ($hour >= 5 && $hour < 12) {
    $greeting = "Good Morning";
} elseif ($hour >= 12 && $hour < 17) {
    $greeting = "Good Afternoon";
} else {
    $greeting = "Good Evening";
}

$busNumber = 'Not assigned';
$routeName = 'Not assigned';
$passengers = 0;
$capacity = 0;
$availableSeats = 0;
$currentTrip = null;
$driverNotifications = [];
$driverUserId = 0;
$driverAvailability = '';
$hasTripConflict = true;

try {
    require_once __DIR__ . '/../config/database.php';
    $driverStmt = $pdo->prepare('SELECT user_id, availability FROM drivers WHERE id=? LIMIT 1');
    $driverStmt->execute([(int)$_SESSION['driver_id']]);
    $driverAccount = $driverStmt->fetch(PDO::FETCH_ASSOC);
    if ($driverAccount) {
        $driverUserId = (int)$driverAccount['user_id'];
        $driverAvailability = $driverAccount['availability'];
    }

    $tripStmt = $pdo->prepare(
        "SELECT t.id AS trip_id, t.trip_status, t.start_time, t.end_time,
                t.passenger_count, v.id AS vehicle_id, v.vehicle_number,
                v.capacity, v.status AS vehicle_status,
                r.id AS route_id, r.route_name, r.status AS route_status
         FROM trips t
         JOIN vehicles v ON v.id=t.vehicle_id
        LEFT JOIN routes r ON r.id=t.route_id
         WHERE t.driver_id=? AND t.trip_date=CURDATE()
           AND t.trip_status IN ('ongoing','scheduled','completed')
         ORDER BY CASE t.trip_status
                    WHEN 'ongoing' THEN 0
                    WHEN 'scheduled' THEN 1
                    ELSE 2
                  END,
                  t.id DESC
         LIMIT 1"
    );
    $tripStmt->execute([(int)$_SESSION['driver_id']]);
    $currentTrip = $tripStmt->fetch();

    if ($currentTrip && $currentTrip['trip_status'] === 'scheduled') {
        $conflictStmt = $pdo->prepare(
            "SELECT id FROM trips
             WHERE trip_status = 'ongoing'
               AND (driver_id = ? OR vehicle_id = ?)
             LIMIT 1"
        );
        $conflictStmt->execute([
            (int)$_SESSION['driver_id'],
            (int)$currentTrip['vehicle_id']
        ]);
        $hasTripConflict = (bool)$conflictStmt->fetchColumn();
    }

    if ($currentTrip) {
        $busNumber = $currentTrip['vehicle_number'] ?: 'Not assigned';
        $routeName = $currentTrip['route_name'] ?: 'Not assigned';
        $capacity = (int)($currentTrip['capacity'] ?: 0);
        $passengers = (int)($currentTrip['passenger_count'] ?: 0);
        $availableSeats = max(0, $capacity - $passengers);
    } else {
        $stmt = $pdo->prepare(
        "SELECT v.id AS vehicle_id, v.vehicle_number, v.capacity,
                r.id AS route_id, r.route_name
         FROM drivers d
         LEFT JOIN vehicles v ON v.driver_id = d.id
         LEFT JOIN routes r ON r.id = v.route_id
         WHERE d.id = ? LIMIT 1"
        );
        $stmt->execute([(int)$_SESSION['driver_id']]);
        $assignment = $stmt->fetch();
        if ($assignment) {
            $busNumber = $assignment['vehicle_number'] ?: 'Not assigned';
            $routeName = $assignment['route_name'] ?: 'Not assigned';
            $capacity = (int)($assignment['capacity'] ?: 0);
            if ($assignment['route_id']) {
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
    }

    if ($driverUserId > 0) {
        $notificationStmt = $pdo->prepare(
            'SELECT title, message, created_at
             FROM notifications
             WHERE user_id=?
             ORDER BY created_at DESC, id DESC
             LIMIT 5'
        );
        $notificationStmt->execute([$driverUserId]);
        $driverNotifications = $notificationStmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
}

if (empty($_SESSION['driver_tracking_csrf'])) {
    $_SESSION['driver_tracking_csrf'] = bin2hex(random_bytes(32));
}
$tripStatus = $currentTrip['trip_status'] ?? 'none';
$trackingEnabled = $tripStatus === 'ongoing';
$canStartTrip = $tripStatus === 'scheduled'
    && $driverAvailability === 'available'
    && !$hasTripConflict
    && ($currentTrip['vehicle_status'] ?? '') === 'active'
    && ($currentTrip['route_status'] ?? '') === 'active';
$tripStatusLabel = $tripStatus === 'ongoing'
    ? 'Trip Active'
    : ($tripStatus === 'scheduled'
        ? 'Scheduled'
        : ($tripStatus === 'completed' ? 'Trip Completed' : 'No Active Trip'));

// Common layout
?>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="driver.css">
<?php include __DIR__ . '/DriverIncludes/driversidebar.php'; ?>

<main class="main-content">

    <!-- Welcome Section -->
    <section class="welcome-section">
        <div>
            <h1>
                <?php echo htmlspecialchars($greeting); ?>,
                <?php echo htmlspecialchars($driverName); ?>!
            </h1>
            <p>Welcome to your CampusRide Driver Dashboard.</p>
        </div>

        <span class="status-badge" id="tripStatus">
            <?php echo htmlspecialchars($tripStatusLabel); ?>
        </span>
    </section>


    <!-- Dashboard Statistics -->
    <section class="stats-grid">

        <div class="stat-card">
            <i class="fa-solid fa-bus"></i>
            <h2><?php echo htmlspecialchars($busNumber); ?></h2>
            <p>Assigned Bus</p>
        </div>

        <div class="stat-card">
            <i class="fa-solid fa-route"></i>
            <h2><?php echo htmlspecialchars($routeName); ?></h2>
            <p>Assigned Route</p>
        </div>

        <div class="stat-card">
            <i class="fa-solid fa-users"></i>
            <h2><?php echo $passengers; ?></h2>
            <p>Passengers on Today's Trip</p>
        </div>

        <div class="stat-card">
            <i class="fa-solid fa-chair"></i>
            <h2><?php echo $availableSeats; ?></h2>
            <p>Remaining Capacity</p>
        </div>

    </section>


    <!-- Trip Control -->
    <section class="dashboard-card trip-control">

        <h2>
            <i class="fa-solid fa-road"></i>
            Live GPS Tracking
        </h2>

        <p id="tripMessage" aria-live="polite">
            <?php if ($tripStatus === 'ongoing'): ?>
                Your trip is active. Enable GPS and start sharing your location when ready.
            <?php elseif ($tripStatus === 'scheduled'): ?>
                <?php echo $canStartTrip
                    ? 'Your trip is scheduled. Start it when you are ready to depart.'
                    : 'Your trip is scheduled, but the driver, vehicle, or route is unavailable. Contact the admin.'; ?>
            <?php elseif ($tripStatus === 'completed'): ?>
                Your latest trip is complete. Wait for the admin to dispatch another trip.
            <?php else: ?>
                No trip is currently assigned to you.
            <?php endif; ?>
        </p>

        <button type="button" id="startTrip" class="start-btn" <?php echo $canStartTrip ? '' : 'disabled'; ?>>
            <i class="fa-solid fa-play"></i>
            Start Trip
        </button>

        <button type="button" id="completeTrip" class="end-btn" <?php echo $tripStatus === 'ongoing' ? '' : 'disabled'; ?>>
            <i class="fa-solid fa-flag-checkered"></i>
            Complete Trip
        </button>

        <button type="button" id="startTracking" class="start-btn" <?php echo $trackingEnabled ? '' : 'disabled'; ?>>
            <i class="fa-solid fa-play"></i>
            Start Tracking
        </button>

        <button type="button" id="stopTracking" class="end-btn" disabled>
            <i class="fa-solid fa-stop"></i>
            Stop Tracking
        </button>

        <p id="trackingStatus" role="status" aria-live="polite">
            <?php echo $trackingEnabled ? 'Tracking is stopped. Start sharing when ready.' : 'GPS tracking is available after your trip starts.'; ?>
        </p>
        <p id="locationReadout"></p>

    </section>

    <section class="dashboard-card">
        <h2><i class="fa-solid fa-bell"></i> Trip Notifications</h2>
        <div id="driverNotifications" aria-live="polite">
            <?php if ($driverNotifications): ?>
                <?php foreach ($driverNotifications as $notification): ?>
                    <p>
                        <strong><?php echo htmlspecialchars($notification['title']); ?></strong><br>
                        <?php echo htmlspecialchars($notification['message']); ?><br>
                        <small><?php echo htmlspecialchars($notification['created_at']); ?></small>
                    </p>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No trip notifications yet.</p>
            <?php endif; ?>
        </div>
    </section>


    <!-- Quick Actions -->
    <section class="dashboard-card">

        <h2>
            <i class="fa-solid fa-bolt"></i>
            Quick Actions
        </h2>

        <div class="quick-actions">

            <a href="passeneger-updates.php">
                <i class="fa-solid fa-users"></i>
                Passenger Updates
            </a>

            <a href="delay-report.php">
                <i class="fa-solid fa-clock"></i>
                Report Delay
            </a>

            <a href="breakdown-report.php">
                <i class="fa-solid fa-wrench"></i>
                Report Breakdown
            </a>

            <a href="emergency.php">
                <i class="fa-solid fa-triangle-exclamation"></i>
                Emergency SOS
            </a>

        </div>

    </section>

</main>

<script>
(() => {
    const startTripButton = document.getElementById('startTrip');
    const completeTripButton = document.getElementById('completeTrip');
    const startButton = document.getElementById('startTracking');
    const stopButton = document.getElementById('stopTracking');
    const trackingStatus = document.getElementById('trackingStatus');
    const locationReadout = document.getElementById('locationReadout');
    const tripBadge = document.getElementById('tripStatus');
    const tripMessage = document.getElementById('tripMessage');
    let tripIsActive = <?php echo json_encode($trackingEnabled); ?>;
    let watchId = null;
    let positionRefreshTimer = null;
    let positionRequestPending = false;
    let lastPositionAt = 0;
    let lastSentAt = 0;
    let retryDelay = 5000;
    let nextLocationAttemptAt = 0;

    async function submitTripAction(action) {
        const body = new URLSearchParams({
            action,
            csrf_token: <?php echo json_encode($_SESSION['driver_tracking_csrf']); ?>
        });
        const response = await fetch('trip-controller.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
            body
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.message || 'The trip could not be updated.');
        }
        return result;
    }

    function stopTracking(message) {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }
        if (positionRefreshTimer !== null) {
            window.clearInterval(positionRefreshTimer);
            positionRefreshTimer = null;
        }
        startButton.disabled = !tripIsActive;
        stopButton.disabled = true;
        if (message) trackingStatus.textContent = message;
    }

    async function sendLocation(position) {
        const now = Date.now();
        if (now - lastSentAt < 5000 || now < nextLocationAttemptAt) return;

        const { latitude, longitude, speed, accuracy } = position.coords;
        if (!Number.isFinite(accuracy) || accuracy < 0 || accuracy > 10000) {
            trackingStatus.textContent = 'GPS accuracy is unavailable or invalid. Waiting for a better location fix.';
            return;
        }
        lastSentAt = now;
        trackingStatus.textContent = 'GPS active. Sending your location securely…';

        const body = new URLSearchParams({
            action: 'location',
            csrf_token: <?php echo json_encode($_SESSION['driver_tracking_csrf']); ?>,
            latitude: String(latitude),
            longitude: String(longitude),
            accuracy: String(accuracy),
            speed: speed === null ? '' : String(speed * 3.6)
        });

        try {
            const response = await fetch('trip-controller.php', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                body
            });
            const result = await response.json();
            if (response.status === 409) {
                tripIsActive = false;
                tripBadge.textContent = 'Trip Completed';
                tripMessage.textContent = 'The trip ended. Location sharing has stopped.';
                startTripButton.disabled = true;
                completeTripButton.disabled = true;
                stopTracking(result.message || 'The trip ended. GPS tracking has stopped.');
                return;
            }
            if (response.status === 401 || response.status === 403) {
                stopTracking(result.message || 'The server rejected this location update.');
                return;
            }
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'The location update failed.');
            }
            retryDelay = 5000;
            nextLocationAttemptAt = 0;
            locationReadout.textContent =
                `Last location shared at ${result.recorded_at}: ${latitude.toFixed(6)}, ${longitude.toFixed(6)} (±${Math.round(accuracy)} m)`;
            trackingStatus.textContent = `Location shared at ${result.recorded_at}.`;
        } catch (error) {
            nextLocationAttemptAt = Date.now() + retryDelay;
            retryDelay = Math.min(retryDelay * 2, 60000);
            trackingStatus.textContent = 'Location could not be sent. Check your internet connection; tracking will retry.';
        }
    }

    function handleLocationError(error) {
        const messages = {
            1: 'Location permission was denied. Allow location access in your browser settings.',
            2: 'GPS location is unavailable. Check that location services are enabled.',
            3: 'GPS request timed out. Retrying for a fresh location…'
        };
        if (error.code === 1) {
            stopTracking(messages[error.code]);
            return;
        }
        trackingStatus.textContent = messages[error.code] || 'Unable to read your GPS location. Retrying…';
    }

    function requestCurrentPosition() {
        if (
            watchId === null ||
            positionRequestPending ||
            Date.now() - lastPositionAt < 5000
        ) return;
        positionRequestPending = true;
        navigator.geolocation.getCurrentPosition(position => {
            positionRequestPending = false;
            lastPositionAt = Date.now();
            sendLocation(position);
        }, error => {
            positionRequestPending = false;
            handleLocationError(error);
        }, {
            enableHighAccuracy: true,
            maximumAge: 0,
            timeout: 15000
        });
    }

    startTripButton.addEventListener('click', async () => {
        startTripButton.disabled = true;
        tripMessage.textContent = 'Starting your assigned trip…';
        try {
            const result = await submitTripAction('start_trip');
            tripIsActive = true;
            tripBadge.textContent = 'Trip Active';
            tripMessage.textContent = 'Your trip is active. Enable GPS and start sharing your location when ready.';
            completeTripButton.disabled = false;
            startButton.disabled = false;
            trackingStatus.textContent = result.message;
        } catch (error) {
            startTripButton.disabled = false;
            tripMessage.textContent = error.message || 'The trip could not be started.';
        }
    });

    completeTripButton.addEventListener('click', async () => {
        if (!window.confirm('Complete this trip and stop GPS sharing?')) return;

        completeTripButton.disabled = true;
        stopTracking('Completing trip…');
        try {
            const result = await submitTripAction('complete_trip');
            tripIsActive = false;
            tripBadge.textContent = 'Trip Completed';
            tripMessage.textContent = result.message;
            startTripButton.disabled = true;
            startButton.disabled = true;
            trackingStatus.textContent = result.message;
        } catch (error) {
            completeTripButton.disabled = false;
            tripMessage.textContent = error.message || 'The trip could not be completed.';
            startButton.disabled = !tripIsActive;
        }
    });

    startButton.addEventListener('click', () => {
        if (!navigator.geolocation) {
            trackingStatus.textContent = 'This browser does not support GPS tracking.';
            return;
        }
        if (watchId !== null) return;

        startButton.disabled = true;
        stopButton.disabled = false;
        trackingStatus.textContent = 'Waiting for GPS permission and a location fix…';
        watchId = navigator.geolocation.watchPosition(position => {
            lastPositionAt = Date.now();
            sendLocation(position);
        }, handleLocationError, {
            enableHighAccuracy: true,
            maximumAge: 5000,
            timeout: 15000
        });
        positionRefreshTimer = window.setInterval(requestCurrentPosition, 5000);
    });

    stopButton.addEventListener('click', () => {
        stopTracking('GPS sharing stopped. Your trip remains active.');
    });

    async function refreshNotifications() {
        try {
            const response = await fetch('driver-notifications.php', {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: { Accept: 'application/json' }
            });
            if (response.status === 401) {
                window.location.href = 'driver-login.php';
                return;
            }
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Notifications could not be refreshed.');
            }
            const wasTripActive = tripIsActive;
            tripIsActive = Boolean(result.active_trip);
            if (!tripIsActive && watchId !== null) {
                stopTracking('The trip ended. GPS tracking has stopped.');
            }
            if (tripIsActive) {
                tripBadge.textContent = 'Trip Active';
                tripMessage.textContent = 'Your trip is active. Enable GPS and start sharing your location when ready.';
                startTripButton.disabled = true;
                completeTripButton.disabled = false;
                startButton.disabled = watchId !== null;
            } else if (wasTripActive) {
                tripBadge.textContent = 'Trip Completed';
                tripMessage.textContent = 'The trip ended. Location sharing has stopped.';
                startTripButton.disabled = true;
                completeTripButton.disabled = true;
                startButton.disabled = true;
            }

            const container = document.getElementById('driverNotifications');
            container.replaceChildren();
            if (result.notifications.length === 0) {
                const empty = document.createElement('p');
                empty.textContent = 'No trip notifications yet.';
                container.appendChild(empty);
                return;
            }

            for (const notification of result.notifications) {
                const item = document.createElement('p');
                const title = document.createElement('strong');
                title.textContent = notification.title;
                const message = document.createElement('span');
                message.textContent = notification.message;
                const created = document.createElement('small');
                created.textContent = notification.created_at;
                item.append(title, document.createElement('br'), message, document.createElement('br'), created);
                container.appendChild(item);
            }
        } catch (error) {
            trackingStatus.textContent = error.message || 'Notifications could not be refreshed.';
        }
    }

    refreshNotifications();
    window.setInterval(refreshNotifications, 5000);
})();
</script>