<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">

    <div class="logo">
        <i class="fa-solid fa-bus"></i>
        <h2>CampusRide</h2>
    </div>

    <nav class="menu">

        <a href="driver.php"
           class="<?= $currentPage === 'driver.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-house"></i>
            <span>Dashboard</span>
        </a>

        <a href="my-bus-route.php"
           class="<?= $currentPage === 'my-bus-route.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-route"></i>
            <span>My Bus & Route</span>
        </a>

        <a href="route-information.php"
           class="<?= $currentPage === 'route-information.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-map-location-dot"></i>
            <span>Route Information</span>
        </a>

        

        <a href="passeneger-updates.php"
           class="<?= $currentPage === 'passeneger-updates.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i>
            <span>Passenger Updates</span>
        </a>

        <a href="delay-report.php"
           class="<?= $currentPage === 'delay-report.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-clock"></i>
            <span>Delay Reporting</span>
        </a>

        <a href="breakdown-report.php"
           class="<?= $currentPage === 'breakdown-report.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-screwdriver-wrench"></i>
            <span>Breakdown Reporting</span>
        </a>

        <a href="emergency.php"
           class="<?= $currentPage === 'emergency.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>Emergency SOS</span>
        </a>

        <a href="profile.php"
           class="<?= $currentPage === 'profile.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-user"></i>
            <span>Driver Profile</span>
        </a>

    </nav>

    <div class="sidebar-bottom">
        <a href="driver-logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </div>

</aside>