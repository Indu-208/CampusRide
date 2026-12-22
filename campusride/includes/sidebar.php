
<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<aside class="sidebar">

    <div class="logo">
        <i class="fa-solid fa-bus"></i>
        <h2>CampusRide</h2>
    </div>

    <div class="menu">

        <a href="driver.php"
           class="<?php echo $currentPage == 'driver.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-house"></i>
            Dashboard
        </a>

        <a href="my-bus-route.php"
            class="<?php echo $currentPage == 'my-bus-route.php' ? 'active' : ''; ?>">
             <i class="fa-solid fa-route"></i>
             My Bus & Route
        </a>
        <a href="route-information.php"
           class="<?php echo $currentPage == 'route-information.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-map-location-dot"></i>
            Route Information
        </a>

        <a href="trip-controller.php"
           class="<?php echo $currentPage == 'trip-controller.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-play"></i>
            Start / End Trip
        </a>

        <a href="passeneger-updates.php"
           class="<?php echo $currentPage == 'passeneger-updates.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i>
            Passenger Updates
        </a>

        <a href="delay-report.php"
           class="<?php echo $currentPage == 'delay-report.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-clock"></i>
            Delay Reporting
        </a>

        <a href="breakdown-report.php"
           class="<?php echo $currentPage == 'breakdown-report.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-screwdriver-wrench"></i>
            Breakdown Reporting
        </a>

        <a href="emergency.php"
           class="<?php echo $currentPage == 'emergency.php' ? 'active' : ''; ?>">
            <i class="fa-solid fa-triangle-exclamation"></i>
            Emergency SOS
        </a>

    </div>

    <div class="sidebar-bottom">
        <a href="../auth/logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            Logout
        </a>
    </div>

</aside>
