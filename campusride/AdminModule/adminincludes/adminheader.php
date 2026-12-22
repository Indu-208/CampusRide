<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/adminfunctions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: adminlogin.php');
    exit;
}

$pageTitles = [
    'dashboard.php'     => 'Dashboard',
    'adminvehicles.php' => 'Vehicle Management',
    'drivers.php'       => 'Driver Management',
    'adminroutes.php'   => 'Route Management',
    'tracking.php'      => 'Live Fleet Tracking',
    'trips.php'         => 'Trip Management',
    'analytics.php'     => 'Demand Analytics',
    'utilization.php'   => 'Fleet Utilization',
    'maintenance.php'   => 'Maintenance',
    'reports.php'       => 'Reports',
    'notifications.php' => 'Notifications',
    'settings.php'      => 'Settings'
];

$currentFile = basename($_SERVER['PHP_SELF']);
$pageTitle   = $pageTitles[$currentFile] ?? 'Admin Panel';
$adminName   = $_SESSION['admin_name'] ?? 'Admin User';
$adminFeedback = null;
$adminFeedbackIsError = isset($_GET['error']);
$errorMessages = [
    'invalid' => 'Check the submitted information and try again.',
    'duplicate' => 'A record with that vehicle or route identifier already exists.',
    'duplicate_email' => 'That email address is already registered.',
    'duplicate_license' => 'That licence number is already registered.',
    'vehicle_unavailable' => 'The selected vehicle is unavailable for this operation.',
    'invalid_route' => 'The selected route does not exist.',
    'invalid_vehicle' => 'The selected vehicle is not available.',
    'invalid_driver' => 'The selected driver is not available.',
    'driver_unavailable' => 'The selected driver is not available.',
    'route_unavailable' => 'The selected route is not active.',
    'schedule_conflict' => 'That driver or vehicle already has a trip at the selected time.',
    'invalid_transition' => 'That status change is not allowed.',
    'in_use' => 'This record is assigned to an active trip or maintenance task.',
    'not_found' => 'The requested record no longer exists.',
    'unlinked_account' => 'This driver has no linked login account and cannot be edited.',
    'save' => 'The change could not be saved because of a database error.'
];
if (isset($_GET['error'])) {
    $errorKey = (string)$_GET['error'];
    $adminFeedback = $errorMessages[$errorKey] ?? 'The request could not be completed.';
} elseif (isset($_GET['saved'])) {
    $savedKey = (string)$_GET['saved'];
    $savedMessages = [
        '1' => 'Changes saved successfully.',
        'updated' => 'Changes updated successfully.',
        'deactivated' => 'The record was deactivated.',
        'activated' => 'The record was activated.',
        'suspended' => 'The route was suspended.',
        'activate' => 'The route was activated.',
        'profile' => 'Administrator profile details saved.',
        'fleet' => 'Fleet settings saved.',
        'alerts' => 'Alert thresholds saved.'
    ];
    $adminFeedback = $savedMessages[$savedKey] ?? 'Changes saved successfully.';
}
?>

<style>
    :root {
        --primary: #7B9268;
        --secondary: #9CB687;
        --accent: #F2F098;
        --background: #FBF9CA;
        --text-dark: #2C3625;
    }

    .admin-header {
        position: fixed;
        top: 0;
        left: 260px;
        right: 0;
        height: 70px;
        background: var(--background);
        border-bottom: 1px solid rgba(123, 146, 104, 0.25);
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 28px;
        z-index: 1000;
        box-sizing: border-box;
        font-family: 'Poppins', sans-serif;
        transition: left 0.3s ease;
    }

    .header-left {
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .sidebar-toggle {
        display: none;
        background: var(--primary);
        color: #FFFFFF;
        border: none;
        width: 38px;
        height: 38px;
        border-radius: 9px;
        font-size: 16px;
        cursor: pointer;
        align-items: center;
        justify-content: center;
        transition: background 0.25s ease;
    }

    .sidebar-toggle:hover {
        background: var(--secondary);
    }

    .header-title h1 {
        margin: 0;
        font-size: 19px;
        font-weight: 600;
        color: var(--text-dark);
    }

    .header-title p {
        margin: 2px 0 0;
        font-size: 11px;
        color: var(--primary);
    }

    .header-right {
        display: flex;
        align-items: center;
        gap: 18px;
    }

    .header-search {
        position: relative;
        display: flex;
        align-items: center;
    }

    .header-search input {
        background: #FFFFFF;
        border: 1px solid var(--secondary);
        border-radius: 9px;
        padding: 8px 14px 8px 36px;
        font-size: 13px;
        color: var(--text-dark);
        width: 220px;
        outline: none;
        font-family: inherit;
        transition: border-color 0.25s ease, box-shadow 0.25s ease;
    }

    .header-search input:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(123, 146, 104, 0.15);
    }

    .header-search i {
        position: absolute;
        left: 12px;
        color: var(--primary);
        font-size: 13px;
    }

    .header-icon-btn {
        position: relative;
        width: 38px;
        height: 38px;
        border-radius: 9px;
        background: #FFFFFF;
        border: 1px solid rgba(123, 146, 104, 0.3);
        color: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        font-size: 15px;
        transition: all 0.25s ease;
    }

    .header-icon-btn:hover {
        background: var(--secondary);
        color: #FFFFFF;
        border-color: var(--secondary);
    }

    .notification-badge {
        position: absolute;
        top: -4px;
        right: -4px;
        background: var(--primary);
        color: var(--accent);
        font-size: 10px;
        font-weight: 700;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .admin-profile {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 5px 12px 5px 6px;
        background: var(--primary);
        border-radius: 10px;
        color: #FFFFFF;
        text-decoration: none;
        transition: background 0.25s ease;
    }

    .admin-profile:hover {
        background: var(--secondary);
    }

    .profile-avatar {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: var(--accent);
        color: var(--text-dark);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 13px;
    }

    .profile-info span {
        display: block;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.2;
    }

    .profile-info small {
        display: block;
        font-size: 10px;
        color: var(--background);
    }

    .sidebar-overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(44, 54, 37, 0.45);
        z-index: 1050;
    }

    .sidebar-overlay.show {
        display: block;
    }

    .admin-feedback {
        position: fixed;
        top: 82px;
        right: 24px;
        max-width: 420px;
        padding: 12px 18px;
        border: 1px solid var(--secondary);
        border-radius: 9px;
        background: #FFFFFF;
        color: var(--text-dark);
        box-shadow: 0 6px 18px rgba(44, 54, 37, 0.14);
        z-index: 1200;
        font: 13px 'Inter', sans-serif;
    }

    .admin-feedback.error {
        border-color: #b94a48;
    }

    @media (max-width: 768px) {
        .admin-header {
            left: 0;
            padding: 0 16px;
        }
        .sidebar-toggle {
            display: flex;
        }
        .header-search {
            display: none;
        }
    }
</style>

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<header class="admin-header">
    <div class="header-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle Sidebar">
            <i class="fa-solid fa-bars"></i>
        </button>
        <div class="header-title">
            <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
            <p>CampusRide Transport Administration</p>
        </div>
    </div>

    <div class="header-right">
        <div class="header-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" placeholder="Search routes, vehicles...">
        </div>

        <a href="notifications.php" class="header-icon-btn" title="Notifications">
            <i class="fa-solid fa-bell"></i>
        </a>

        <a href="settings.php" class="admin-profile">
            <div class="profile-avatar">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <div class="profile-info">
                <span><?php echo htmlspecialchars($adminName); ?></span>
                <small>Administrator</small>
            </div>
        </a>
    </div>
</header>

<?php if ($adminFeedback !== null): ?>
    <div class="admin-feedback <?= $adminFeedbackIsError ? 'error' : '' ?>" role="<?= $adminFeedbackIsError ? 'alert' : 'status' ?>">
        <?= htmlspecialchars($adminFeedback, ENT_QUOTES, 'UTF-8') ?>
    </div>
    <script>
        window.setTimeout(() => document.querySelector('.admin-feedback')?.remove(), 5000);
    </script>
<?php endif; ?>

<script>
    const sidebarToggle  = document.getElementById('sidebarToggle');
    const adminSidebar   = document.getElementById('adminSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (sidebarToggle && adminSidebar && sidebarOverlay) {
        sidebarToggle.addEventListener('click', () => {
            adminSidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
        });

        sidebarOverlay.addEventListener('click', () => {
            adminSidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
        });
    }
</script>