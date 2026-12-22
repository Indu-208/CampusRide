<?php
$menuItems = [
    ['Dashboard', 'fa-solid fa-gauge-high', 'dashboard.php'],
    ['Vehicle Management', 'fa-solid fa-bus-simple', 'adminvehicles.php'],
    ['Driver Management', 'fa-solid fa-id-card', 'drivers.php'],
    ['Route Management', 'fa-solid fa-route', 'adminroutes.php'],
    ['Live Fleet Tracking', 'fa-solid fa-map-location-dot', 'tracking.php'],
    ['Trip Management', 'fa-solid fa-calendar-check', 'trips.php'],
    ['Transport Analytics', 'fa-solid fa-chart-column', 'analytics.php'],
    ['Fleet Utilization', 'fa-solid fa-chart-pie', 'utilization.php'],
    ['Maintenance', 'fa-solid fa-screwdriver-wrench', 'maintenance.php'],
    ['Reports', 'fa-solid fa-file-lines', 'reports.php'],
    ['Notifications', 'fa-solid fa-bell', 'notifications.php'],
    ['Settings', 'fa-solid fa-gear', 'settings.php']
];

$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Font Awesome CDN (Required for icons to render) -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

<style>
    :root {
        --primary: #7B9268;     /* Sage Green - Sidebar Background */
        --secondary: #9CB687;   /* Soft Olive - Hover State */
        --accent: #F2F098;      /* Warm Yellow - Active State */
        --background: #FBF9CA;  /* Cream - Subtitles & Page Canvas */
        --text-dark: #2C3625;   /* Deep Forest - High contrast text on yellow */
    }

    body {
        background-color: var(--background);
        margin: 0;
        font-family: 'Poppins', sans-serif;
    }

    .admin-sidebar {
        width: 260px;
        height: 100vh;
        background: var(--primary);
        position: fixed;
        top: 0;
        left: 0;
        overflow-y: auto;
        z-index: 1100;
        padding: 25px 15px;
        box-sizing: border-box;
        transition: transform 0.3s ease;
    }

    /* Custom Scrollbar */
    .admin-sidebar::-webkit-scrollbar {
        width: 5px;
    }
    .admin-sidebar::-webkit-scrollbar-thumb {
        background: var(--secondary);
        border-radius: 10px;
    }

    /* Logo */
    .sidebar-logo {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0 12px 22px;
        margin-bottom: 18px;
        border-bottom: 1px solid rgba(251, 249, 202, 0.2);
        color: #FFFFFF;
    }
    .logo-icon {
        width: 43px;
        height: 43px;
        border-radius: 12px;
        background: var(--accent);
        display: flex;
        justify-content: center;
        align-items: center;
        color: var(--text-dark);
        font-size: 21px;
        flex-shrink: 0;
    }
    .sidebar-logo h2 {
        font-size: 17px;
        margin: 0;
        font-weight: 600;
    }
    .sidebar-logo span {
        display: block;
        color: var(--background);
        font-size: 11px;
        margin-top: 2px;
    }

    /* Menu */
    .sidebar-menu {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .sidebar-menu li {
        margin-bottom: 5px;
    }
    .sidebar-menu a {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 11px 12px;
        text-decoration: none;
        color: #FFFFFF;
        border-radius: 9px;
        font-size: 13px;
        transition: all 0.25s ease;
    }
    .sidebar-menu a i {
        width: 20px;
        text-align: center;
        font-size: 15px;
        color: var(--background);
        flex-shrink: 0;
        transition: color 0.25s ease;
    }
    .sidebar-menu a:hover {
        background: var(--secondary);
        color: #FFFFFF;
        transform: translateX(3px);
    }
    .sidebar-menu a:hover i {
        color: #FFFFFF;
    }
    .sidebar-menu a.active {
        background: var(--accent);
        color: var(--text-dark);
        font-weight: 600;
    }
    .sidebar-menu a.active i {
        color: var(--text-dark);
    }

    /* Logout */
    .sidebar-footer {
        margin-top: 25px;
        padding: 18px 0 0;
        border-top: 1px solid rgba(251, 249, 202, 0.2);
    }
    .sidebar-footer a {
        display: flex;
        align-items: center;
        gap: 13px;
        text-decoration: none;
        color: var(--background);
        font-size: 13px;
        padding: 11px 12px;
        border-radius: 9px;
        transition: 0.25s ease;
    }
    .sidebar-footer a i {
        font-size: 15px;
        width: 20px;
        text-align: center;
    }
    .sidebar-footer a:hover {
        background: var(--secondary);
        color: #FFFFFF;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .admin-sidebar {
            transform: translateX(-100%);
        }
        .admin-sidebar.show {
            transform: translateX(0);
        }
    }
</style>

<aside class="admin-sidebar" id="adminSidebar">
    <!-- Logo -->
    <div class="sidebar-logo">
        <div class="logo-icon">
            <i class="fa-solid fa-bus-simple"></i>
        </div>
        <div>
            <h2>CampusRide</h2>
            <span>Transport Administration</span>
        </div>
    </div>

    <!-- Navigation Items -->
    <ul class="sidebar-menu">
        <?php foreach ($menuItems as $item): ?>
            <?php $isActive = ($currentPage === $item[2]); ?>
            <li>
                <a href="<?php echo htmlspecialchars($item[2]); ?>" 
                   class="<?php echo $isActive ? 'active' : ''; ?>" 
                   <?php echo $isActive ? 'aria-current="page"' : ''; ?>>
                    <i class="<?php echo htmlspecialchars($item[1]); ?>"></i>
                    <span><?php echo htmlspecialchars($item[0]); ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <!-- Logout -->
    <div class="sidebar-footer">
        <a href="adminlogout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>