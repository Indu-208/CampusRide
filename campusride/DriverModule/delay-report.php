<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['driver_id'])) {
    header('Location: driver-login.php');
    exit;
}

date_default_timezone_set('Asia/Kolkata');

$pageTitle = "Delay Reporting";
$successMessage = "";
$errorMessage = "";

$stops = [
    "Palakonda",
    "Veeraghattam",
    "Seethampeta Road",
    "Narasannapeta Junction",
    "Tekkali"
];

if (!isset($_SESSION['delay_reports'])) {
    $_SESSION['delay_reports'] = [];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $reason = trim($_POST['delay_reason'] ?? '');
    $stop = trim($_POST['affected_stop'] ?? '');
    $minutes = filter_input(INPUT_POST, 'delay_minutes', FILTER_VALIDATE_INT);
    $description = trim($_POST['description'] ?? '');

    $validReasons = [
        "Heavy Traffic",
        "Bad Weather",
        "Road Work",
        "Passenger Delay",
        "Vehicle Issue",
        "Other"
    ];

    if (
        !in_array($reason, $validReasons, true) ||
        !in_array($stop, $stops, true) ||
        $minutes === false ||
        $minutes === null ||
        $minutes < 1 ||
        $minutes > 1440
    ) {
        $errorMessage = "Please enter valid delay details.";
    } else {

        $_SESSION['delay_reports'][] = [
            "reason" => $reason,
            "stop" => $stop,
            "minutes" => $minutes,
            "description" => $description,
            "reported_at" => date("d M Y, h:i A")
        ];

        $successMessage = "Delay report submitted successfully.";
    }
}

$delayReports = array_reverse($_SESSION['delay_reports']);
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
        <h1>Delay Reporting</h1>
        <p>Report delays and keep transport management informed.</p>
    </div>

    <?php if ($successMessage): ?>
        <div class="success-message">
            <i class="fa-solid fa-circle-check"></i>
            <?php echo htmlspecialchars($successMessage); ?>
        </div>
    <?php endif; ?>

    <?php if ($errorMessage): ?>
        <div class="error-message">
            <i class="fa-solid fa-circle-exclamation"></i>
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <div class="delay-page-layout">

        <!-- Delay Report Form -->
        <section class="delay-form-card">

            <div class="section-heading">
                <div class="heading-icon">
                    <i class="fa-solid fa-clock"></i>
                </div>

                <div>
                    <h2>Submit Delay Report</h2>
                    <p>Provide the details of your bus delay.</p>
                </div>
            </div>

            <form method="POST" action="delay-report.php">

                <div class="form-group">
                    <label>Reason for Delay</label>

                    <select name="delay_reason" required>
                        <option value="">Choose a reason</option>
                        <option value="Heavy Traffic">Heavy Traffic</option>
                        <option value="Bad Weather">Bad Weather</option>
                        <option value="Road Work">Road Work</option>
                        <option value="Passenger Delay">Passenger Delay</option>
                        <option value="Vehicle Issue">Vehicle Issue</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Affected Stop</label>

                    <select name="affected_stop" required>
                        <option value="">Choose affected stop</option>

                        <?php foreach ($stops as $stop): ?>
                            <option value="<?php echo htmlspecialchars($stop); ?>">
                                <?php echo htmlspecialchars($stop); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Expected Delay (Minutes)</label>

                    <input
                        type="number"
                        name="delay_minutes"
                        min="1"
                        max="1440"
                        placeholder="Example: 15"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Additional Description</label>

                    <textarea
                        name="description"
                        rows="4"
                        placeholder="Enter additional information..."
                    ></textarea>
                </div>

                <button type="submit" class="delay-submit-btn">
                    <i class="fa-solid fa-paper-plane"></i>
                    Submit Report
                </button>

            </form>

        </section>

        <!-- Recent Reports -->
        <section class="delay-history-card">

            <div class="section-heading">
                <div class="heading-icon">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>

                <div>
                    <h2>Recent Reports</h2>
                    <p>Your previously submitted delay reports.</p>
                </div>
            </div>

            <?php if (empty($delayReports)): ?>

                <div class="empty-reports">
                    <i class="fa-solid fa-file-circle-check"></i>
                    <h3>No Reports Yet</h3>
                    <p>Your submitted delay reports will appear here.</p>
                </div>

            <?php else: ?>

                <?php foreach ($delayReports as $report): ?>

                    <div class="delay-report-item">

                        <div class="delay-report-top">
                            <h3>
                                <?php echo htmlspecialchars($report['reason']); ?>
                            </h3>

                            <span class="delay-status">Reported</span>
                        </div>

                        <p>
                            <i class="fa-solid fa-location-dot"></i>
                            <?php echo htmlspecialchars($report['stop']); ?>
                        </p>

                        <p>
                            <i class="fa-solid fa-hourglass-half"></i>
                            <?php echo (int)$report['minutes']; ?> minutes delay
                        </p>

                        <p>
                            <i class="fa-solid fa-comment"></i>
                            <?php echo htmlspecialchars($report['description'] ?: 'No additional description'); ?>
                        </p>

                        <small>
                            <?php echo htmlspecialchars($report['reported_at']); ?>
                        </small>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    </div>

</main>

</body>
</html>