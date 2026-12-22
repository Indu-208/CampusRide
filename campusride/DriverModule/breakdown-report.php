<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['driver_id'])) {
    header('Location: driver-login.php');
    exit;
}

date_default_timezone_set('Asia/Kolkata');

$pageTitle = "Breakdown Reporting";
$successMessage = "";
$errorMessage = "";

$stops = [
    "Palakonda",
    "Veeraghattam",
    "Seethampeta Road",
    "Narasannapeta Junction",
    "Tekkali",
    "Other Location"
];

$problemTypes = [
    "Engine Problem",
    "Tyre Puncture",
    "Brake Problem",
    "Battery Problem",
    "Fuel Problem",
    "Electrical Problem",
    "Other"
];

if (!isset($_SESSION['breakdown_reports'])) {
    $_SESSION['breakdown_reports'] = [];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $problem = trim($_POST['problem_type'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $severity = trim($_POST['severity'] ?? '');
    $busStatus = trim($_POST['bus_status'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (
        !in_array($problem, $problemTypes, true) ||
        !in_array($location, $stops, true) ||
        !in_array($severity, ['Minor', 'Major', 'Critical'], true) ||
        !in_array($busStatus, ['Can Continue', 'Cannot Continue'], true)
    ) {
        $errorMessage = "Please provide valid breakdown details.";
    } else {

        $_SESSION['breakdown_reports'][] = [
            "problem" => $problem,
            "location" => $location,
            "severity" => $severity,
            "bus_status" => $busStatus,
            "description" => $description,
            "reported_at" => date("d M Y, h:i A")
        ];

        $successMessage = "Breakdown report submitted successfully.";
    }
}

$breakdownReports = array_reverse($_SESSION['breakdown_reports']);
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
        <h1>Breakdown Reporting</h1>
        <p>Report vehicle problems and notify transport management immediately.</p>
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

    <div class="breakdown-page-layout">

        <!-- Breakdown Form -->
        <section class="breakdown-form-card">

            <div class="section-heading">
                <div class="heading-icon">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>

                <div>
                    <h2>Report Vehicle Breakdown</h2>
                    <p>Enter the vehicle issue details below.</p>
                </div>
            </div>

            <form method="POST" action="breakdown-report.php">

                <div class="form-group">
                    <label>Type of Problem</label>

                    <select name="problem_type" required>
                        <option value="">Select vehicle problem</option>

                        <?php foreach ($problemTypes as $type): ?>
                            <option value="<?php echo htmlspecialchars($type); ?>">
                                <?php echo htmlspecialchars($type); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Breakdown Location</label>

                    <select name="location" required>
                        <option value="">Select location</option>

                        <?php foreach ($stops as $stop): ?>
                            <option value="<?php echo htmlspecialchars($stop); ?>">
                                <?php echo htmlspecialchars($stop); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Problem Severity</label>

                    <select name="severity" required>
                        <option value="">Select severity</option>
                        <option value="Minor">Minor</option>
                        <option value="Major">Major</option>
                        <option value="Critical">Critical</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Can the Bus Continue?</label>

                    <select name="bus_status" required>
                        <option value="">Select bus condition</option>
                        <option value="Can Continue">Yes, Bus Can Continue</option>
                        <option value="Cannot Continue">No, Bus Cannot Continue</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Problem Description</label>

                    <textarea
                        name="description"
                        rows="4"
                        maxlength="1000"
                        placeholder="Describe the vehicle problem..."
                    ></textarea>
                </div>

                <button type="submit" class="breakdown-submit-btn">
                    <i class="fa-solid fa-paper-plane"></i>
                    Submit Breakdown Report
                </button>

            </form>

        </section>

        <!-- Breakdown History -->
        <section class="breakdown-history-card">

            <div class="section-heading">
                <div class="heading-icon">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>

                <div>
                    <h2>Breakdown History</h2>
                    <p>Previously submitted vehicle reports.</p>
                </div>
            </div>

            <?php if (empty($breakdownReports)): ?>

                <div class="empty-reports">
                    <i class="fa-solid fa-clipboard-check"></i>
                    <h3>No Breakdown Reports</h3>
                    <p>Your submitted reports will appear here.</p>
                </div>

            <?php else: ?>

                <?php foreach ($breakdownReports as $report): ?>

                    <div class="breakdown-report-item">

                        <div class="breakdown-report-top">
                            <h3>
                                <?php echo htmlspecialchars($report['problem']); ?>
                            </h3>

                            <span class="breakdown-severity">
                                <?php echo htmlspecialchars($report['severity']); ?>
                            </span>
                        </div>

                        <p>
                            <i class="fa-solid fa-location-dot"></i>
                            <?php echo htmlspecialchars($report['location']); ?>
                        </p>

                        <p>
                            <i class="fa-solid fa-bus"></i>
                            <?php echo htmlspecialchars($report['bus_status']); ?>
                        </p>

                        <p>
                            <i class="fa-solid fa-comment"></i>
                            <?php echo htmlspecialchars($report['description'] ?: 'No description provided'); ?>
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