<?php
date_default_timezone_set('Asia/Kolkata');
$lastUpdated = date('d F Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy & Security | Campus Ride</title>
    <link rel="stylesheet" href="privacy-security.css">
    <link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<header class="navbar">
    <a href="index.php" class="logo">
        <i class="fas fa-bus"></i> Campus Ride
    </a>
    <a href="javascript:history.back()" class="back-btn">
        <i class="fas fa-arrow-left"></i> Go Back
    </a>
</header>

<section class="hero">
    <div class="hero-content">
        <span class="tag">YOUR SAFETY MATTERS</span>
        <h1>Privacy & Policy</h1>
        <p>
            Your journey, your information, your privacy.
            We are committed to keeping your Campus Ride
            experience safe, secure and reliable.
        </p>
        <div class="updated">
            <i class="fas fa-calendar-alt"></i>
            Last Updated: <?php echo $lastUpdated; ?>
        </div>
    </div>
    <div class="hero-icon">
        <i class="fas fa-shield-halved"></i>
    </div>
</section>

<main class="container">

    <section class="intro">
        <h2>Your Privacy Comes First</h2>
        <p>
            Campus Ride is designed to make college transportation
            convenient and safe. We respect your privacy and aim
            to protect the personal information shared through
            our platform.
        </p>
    </section>

    <div class="section-heading">
        <span>OUR COMMITMENT</span>
        <h2>Privacy & Policies</h2>
    </div>

    <div class="policy-grid">

        <article class="policy-card">
            <div class="icon"><i class="fas fa-user-shield"></i></div>
            <h3>Personal Information</h3>
            <p>
                We may collect names, contact numbers, login
                credentials and account details to provide
                transportation services.
            </p>
        </article>

        <article class="policy-card">
            <div class="icon"><i class="fas fa-location-dot"></i></div>
            <h3>GPS Location Privacy</h3>
            <p>
                Bus location information is used to provide
                live tracking and help students understand
                bus movement during active trips.
            </p>
        </article>

        <article class="policy-card">
            <div class="icon"><i class="fas fa-lock"></i></div>
            <h3>Account Security</h3>
            <p>
                We aim to protect user accounts through
                authentication, secure password storage
                and session management.
            </p>
        </article>

        <article class="policy-card">
            <div class="icon"><i class="fas fa-database"></i></div>
            <h3>Data Protection</h3>
            <p>
                Personal details, driver information and
                transportation records should only be
                accessible to authorized users.
            </p>
        </article>

        <article class="policy-card">
            <div class="icon"><i class="fas fa-triangle-exclamation"></i></div>
            <h3>SOS & Emergency Alerts</h3>
            <p>
                Emergency alerts may include relevant trip
                and location information to help authorized
                personnel respond to emergencies.
            </p>
        </article>

        <article class="policy-card">
            <div class="icon"><i class="fas fa-user-check"></i></div>
            <h3>User Rights</h3>
            <p>
                Users can request access to their personal
                information and ask for corrections or
                deletion, subject to applicable requirements.
            </p>
        </article>

    </div>

    <section class="security-section">
        <div class="security-icon">
            <i class="fas fa-shield-heart"></i>
        </div>
        <div>
            <h2>How We Keep Campus Ride Secure</h2>
            <ul>
                <li>Secure authentication for registered users.</li>
                <li>Passwords should be stored using secure hashing.</li>
                <li>Access to role-specific information is restricted.</li>
                <li>GPS data is used for transportation purposes.</li>
                <li>Users should log out after using shared devices.</li>
                <li>Security concerns can be reported to the support team.</li>
            </ul>
        </div>
    </section>

    <section class="contact-section">
        <h2>Have a Privacy or Security Concern?</h2>
        <p>
            If you notice suspicious activity or have questions
            about your information, please contact the Campus
            Ride administration team.
        </p>
        <a href="mailto:campusride.support@gmail.com" class="contact-btn">
            <i class="fas fa-envelope"></i> Contact Support
        </a>
    </section>

</main>

<footer>
    <p>© <?php echo date('Y'); ?> Campus Ride. All Rights Reserved.</p>
    <p>Designed for safer and smarter campus transportation.</p>
</footer>

</body>
</html>