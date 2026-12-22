<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['driver_id'])) {
    header('Location: driver-login.php');
    exit;
}

$pageTitle = 'Driver Profile';
$message = '';
$error = '';

try {
    require_once __DIR__ . '/../config/database.php';
    $stmt = $pdo->prepare(
        "SELECT d.id,d.license_number,d.experience_years,d.availability,
                u.id AS user_id,u.full_name,u.email,u.phone,
                v.vehicle_number,v.vehicle_name,r.route_name
         FROM drivers d
         JOIN campusride_users u ON u.id=d.user_id
         LEFT JOIN vehicles v ON v.driver_id=d.id
         LEFT JOIN routes r ON r.id=v.route_id
         WHERE d.id=? LIMIT 1"
    );
    $stmt->execute([(int)$_SESSION['driver_id']]);
    $profile = $stmt->fetch();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $phone = trim($_POST['phone'] ?? '');
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            $error = 'Please enter a valid 10-digit phone number.';
        } else {
            $update = $pdo->prepare(
                "UPDATE campusride_users SET phone=? WHERE id=?"
            );
            $update->execute([$phone, (int)$profile['user_id']]);
            $message = 'Profile updated successfully.';
            $profile['phone'] = $phone;
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $error = 'Profile information is temporarily unavailable.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="driver.css">
</head>
<body>
<?php include __DIR__ . '/DriverIncludes/driversidebar.php'; ?>
<main class="main-content">
    <div class="page-heading">
        <h1>Driver Profile</h1>
        <p>Your assigned account and operational information.</p>
    </div>
    <?php if ($message): ?><p><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if (!$profile): ?>
        <p>No driver profile available.</p>
    <?php else: ?>
        <section class="dashboard-card">
            <h2><?= htmlspecialchars($profile['full_name']) ?></h2>
            <p>Email: <?= htmlspecialchars($profile['email']) ?></p>
            <p>License: <?= htmlspecialchars($profile['license_number']) ?></p>
            <p>Experience: <?= $profile['experience_years'] !== null ? (int)$profile['experience_years'] . ' years' : 'Not available' ?></p>
            <p>Availability: <?= htmlspecialchars(ucfirst(str_replace('_',' ', $profile['availability']))) ?></p>
            <p>Assigned Vehicle: <?= htmlspecialchars($profile['vehicle_number'] ?: 'No vehicle assigned') ?></p>
            <p>Assigned Route: <?= htmlspecialchars($profile['route_name'] ?: 'No route assigned') ?></p>
            <form method="POST">
                <label for="phone">Phone Number</label>
                <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($profile['phone'] ?: '') ?>" maxlength="20" required>
                <button type="submit">Save Phone Number</button>
            </form>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
