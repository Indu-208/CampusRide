
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('BASE_URL')) {
    define('BASE_URL', '/Campus_Ride');
}

$pageTitle = $pageTitle ?? 'CampusRide | Smart Campus Transportation';

$currentPage = basename($_SERVER['PHP_SELF']);

$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? 'Student';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>

        :root {
            --primary: #7B9268;
            --secondary: #9CB687;
            --accent: #F2F098;
            --background: #FBF9CA;
            --dark: #263321;
            --white: #FFFFFF;
            --text: #424A3D;
            --border: #E5E7D4;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            color: var(--dark);
            background: white;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* HEADER */

        .main-navbar {
            width: 100%;
            min-height: 82px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
            padding: 0 6%;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
        }

        /* LOGO */

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 25px;
            font-weight: 800;
            color: var(--primary);
            white-space: nowrap;
            flex-shrink: 0;
        }

        .brand-logo {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
        }

        .brand span {
            color: var(--dark);
        }

        /* DESKTOP NAVIGATION */

        .nav-links {
            display: flex;
            flex: 1;
            align-items: center;
            justify-content: center;
            gap: 25px;
        }

        .nav-links a {
            font-size: 14px;
            font-weight: 600;
            color: var(--text);
            transition: 0.3s;
            position: relative;
            white-space: nowrap;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: var(--primary);
        }

        .nav-links a.active::after {
            content: "";
            position: absolute;
            width: 60%;
            height: 3px;
            background: var(--primary);
            bottom: -10px;
            left: 0;
            border-radius: 10px;
        }

        /* ACCOUNT AREA */

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 15px;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .welcome-text {
            font-size: 15px;
            font-weight: 600;
            color: var(--text);
        }

        /* CLICKABLE PROFILE ICON */

        .profile-avatar-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            z-index: 1002;
            text-decoration: none;
        }

        .profile-avatar-header {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: var(--secondary);
            color: white;
            border: 2px solid var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 21px;
            cursor: pointer;
            transition: 0.3s;
            overflow: hidden;
        }

        .profile-avatar-header:hover {
            background: var(--primary);
            transform: scale(1.08);
        }

        /* GUEST BUTTONS */

        .login-btn,
        .register-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 19px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            transition: 0.3s;
        }

        .login-btn {
            border: 1.5px solid var(--primary);
            color: var(--primary);
        }

        .login-btn:hover {
            background: var(--primary);
            color: white;
        }

        .register-btn {
            background: var(--primary);
            color: white;
        }

        .register-btn:hover {
            background: var(--dark);
        }

        /* MOBILE MENU BUTTON */

        .menu-toggle {
            display: none;
            border: none;
            background: var(--background);
            color: var(--dark);
            font-size: 22px;
            width: 43px;
            height: 43px;
            border-radius: 9px;
            cursor: pointer;
        }

        /* MOBILE SIDEBAR */

        .mobile-sidebar {
            position: fixed;
            top: 0;
            right: -320px;
            width: 300px;
            max-width: 85%;
            height: 100vh;
            background: white;
            z-index: 2001;
            padding: 25px;
            transition: 0.35s ease;
            box-shadow: -5px 0 25px rgba(0,0,0,0.12);
            overflow-y: auto;
        }

        .mobile-sidebar.open {
            right: 0;
        }

        .sidebar-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 25px;
        }

        .sidebar-top .brand {
            font-size: 21px;
        }

        .sidebar-close {
            border: none;
            background: var(--background);
            width: 38px;
            height: 38px;
            border-radius: 8px;
            font-size: 23px;
            cursor: pointer;
        }

        .mobile-sidebar nav {
            display: flex;
            flex-direction: column;
        }

        .mobile-sidebar nav a {
            padding: 14px 10px;
            border-bottom: 1px solid var(--border);
            color: var(--text);
            font-size: 14px;
            font-weight: 600;
        }

        .mobile-sidebar nav a:hover {
            color: var(--primary);
            background: var(--background);
        }

        .mobile-sidebar nav a.active {
            color: var(--primary);
            background: var(--background);
        }

        .mobile-actions {
            display: flex;
            flex-direction: column;
            gap: 13px;
            margin-top: 25px;
        }

        .mobile-profile-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 13px;
            background: var(--background);
            border-radius: 10px;
            font-weight: 600;
            color: var(--dark);
        }

        .mobile-profile-link .profile-avatar-header {
            width: 40px;
            height: 40px;
        }

        .sidebar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.45);
            z-index: 2000;
            display: none;
        }

        .sidebar-overlay.show {
            display: block;
        }

        /* RESPONSIVE */

        @media(max-width: 1100px) {

            .main-navbar {
                padding: 0 4%;
            }

            .nav-links {
                gap: 15px;
            }

            .nav-links a {
                font-size: 13px;
            }
        }

        @media(max-width: 900px) {

            .nav-links,
            .nav-actions {
                display: none;
            }

            .menu-toggle {
                display: block;
            }
        }

        @media(max-width: 480px) {

            .main-navbar {
                min-height: 70px;
                padding: 0 5%;
            }

            .brand {
                font-size: 21px;
            }
        }
    
        .profile-avatar-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 9999;
            text-decoration: none;
            cursor: pointer;
            pointer-events: auto;
        }

        .profile-avatar-header {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background-color: #7B9268;
            color: #FBF9CA;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            cursor: pointer;
        }


    </style>

</head>

<body>

<!-- HEADER -->

<header class="main-navbar">

    <!-- LOGO -->

    <a href="<?= BASE_URL ?>/home.php" class="brand">

        <div class="brand-logo">
            <i class="fa-solid fa-bus"></i>
        </div>

        <div>
            Campus<span>Ride</span>
        </div>

    </a>


    <!-- DESKTOP NAVIGATION -->

    <nav class="nav-links">

        <a href="<?= BASE_URL ?>/home.php"
           class="<?= $currentPage === 'home.php' ? 'active' : '' ?>">
            Home
        </a>
        <a href="<?= BASE_URL ?>/routes.php"
           class="<?= $currentPage === 'routes.php' ? 'active' : '' ?>">
            Routes
        </a>

        <a href="<?= BASE_URL ?>/vehicles.php"
           class="<?= $currentPage === 'vehicles.php' ? 'active' : '' ?>">
            Vehicles
        </a>
        <a href="<?= BASE_URL ?>/about.php"
           class="<?= $currentPage === 'about.php' ? 'active' : '' ?>">
            About
        </a>

        <?php if ($isLoggedIn): ?>

            
            <a href="<?= BASE_URL ?>/track.php"
               class="<?= $currentPage === 'track.php' ? 'active' : '' ?>"
               <?= $currentPage === 'track.php' ? 'aria-current="page"' : '' ?>>
                Track Bus
            </a>

        <?php endif; ?>

        <a href="<?= BASE_URL ?>/contact.php">
            Contact
        </a>

    </nav>


    <!-- ACCOUNT SECTION -->

    <div class="nav-actions">

        <?php if ($isLoggedIn): ?>

            <span class="welcome-text">
                Welcome, <?= htmlspecialchars($userName) ?>
            </span>

            <!-- PROFILE ICON: CLICK TO OPEN PROFILE.PHP -->


        <a href="<?= BASE_URL ?>/profile.php"
        class="profile-avatar-link"
        title="My Profile"
        aria-label="Open My Profile">

            <div class="profile-avatar-header">
                <i class="fa-solid fa-user"></i>
            </div>

        </a>


        <?php else: ?>

            <a href="<?= BASE_URL ?>/login.php" class="login-btn">
                Login
            </a>

            <a href="<?= BASE_URL ?>/register.php" class="register-btn">
                Get Started
            </a>

        <?php endif; ?>

    </div>


    <!-- MOBILE MENU BUTTON -->

    <button class="menu-toggle"
            id="menuToggle"
            aria-label="Open menu"
            aria-expanded="false">

        <i class="fa-solid fa-bars"></i>

    </button>

</header>


<!-- MOBILE OVERLAY -->

<div class="sidebar-overlay" id="sidebarOverlay"></div>


<!-- MOBILE SIDEBAR -->

<aside class="mobile-sidebar" id="mobileSidebar">

    <div class="sidebar-top">

        <a href="<?= BASE_URL ?>/home.php" class="brand">
            <div class="brand-logo">C</div>
            <div>Campus<span>Ride</span></div>
        </a>

        <button class="sidebar-close"
                id="sidebarClose"
                aria-label="Close menu">

            &times;

        </button>

    </div>


    <nav>

        <a href="<?= BASE_URL ?>/home.php">
            <i class="fa-solid fa-house"></i>
            &nbsp; Home
        </a>

        <a href="<?= BASE_URL ?>/about.php">
            <i class="fa-solid fa-circle-info"></i>
            &nbsp; About
        </a>

        <a href="<?= BASE_URL ?>/routes.php">
            <i class="fa-solid fa-route"></i>
            &nbsp; Routes
        </a>

        <a href="<?= BASE_URL ?>/vehicles.php">
            <i class="fa-solid fa-bus"></i>
            &nbsp; Vehicles
        </a>

        <?php if ($isLoggedIn): ?>

            <a href="<?= BASE_URL ?>/track.php"
               class="<?= $currentPage === 'track.php' ? 'active' : '' ?>"
               <?= $currentPage === 'track.php' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-location-dot"></i>
                &nbsp; Track Bus
            </a>

        <?php endif; ?>

        <a href="<?= BASE_URL ?>/contact.php">
            <i class="fa-solid fa-envelope"></i>
            &nbsp; Contact
        </a>

    </nav>


    <!-- MOBILE ACCOUNT -->

    <div class="mobile-actions">

        <?php if ($isLoggedIn): ?>

            <a href="<?= BASE_URL ?>/profile.php"
               class="mobile-profile-link">

                <div class="profile-avatar-header">
                    <i class="fa-solid fa-user"></i>
                </div>

                <span>
                    Welcome, <?= htmlspecialchars($userName) ?>

                    <small style="display:block;font-weight:400;">
                        View Profile
                    </small>
                </span>

            </a>

        <?php else: ?>

            <a href="<?= BASE_URL ?>/login.php" class="login-btn">
                Login
            </a>

            <a href="<?= BASE_URL ?>/register.php" class="register-btn">
                Get Started
            </a>

        <?php endif; ?>

    </div>

</aside>


<!-- MOBILE MENU JAVASCRIPT -->

<script>

const menuToggle = document.getElementById('menuToggle');
const mobileSidebar = document.getElementById('mobileSidebar');
const sidebarOverlay = document.getElementById('sidebarOverlay');
const sidebarClose = document.getElementById('sidebarClose');

function openSidebar() {

    mobileSidebar.classList.add('open');
    sidebarOverlay.classList.add('show');

    menuToggle.setAttribute('aria-expanded', 'true');

    document.body.style.overflow = 'hidden';

}

function closeSidebar() {

    mobileSidebar.classList.remove('open');
    sidebarOverlay.classList.remove('show');

    menuToggle.setAttribute('aria-expanded', 'false');

    document.body.style.overflow = '';

}

menuToggle.addEventListener('click', openSidebar);

sidebarClose.addEventListener('click', closeSidebar);

sidebarOverlay.addEventListener('click', closeSidebar);

document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        closeSidebar();
    }

});

mobileSidebar.querySelectorAll('a').forEach(function(link) {

    link.addEventListener('click', closeSidebar);

});

</script>

</body>
</html>
