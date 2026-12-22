
<?php
$pageTitle = "About Us | CampusRide";
require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ABOUT PAGE */
:root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --background: #FBF9CA;
    --dark: #263522;
    --white: #ffffff;
}

* {
    box-sizing: border-box;
}

.about-page {
    font-family: Arial, sans-serif;
    color: var(--dark);
    background: var(--background);
}

.about-hero {
    min-height: 390px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 80px 20px;
    background:
        linear-gradient(rgba(35, 53, 32, .72), rgba(35, 53, 32, .72)),
        url('https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1600&q=85');
    background-position: center;
    background-size: cover;
    color: white;
}

.about-hero-content {
    max-width: 800px;
}

.about-hero h1 {
    font-size: clamp(36px, 5vw, 55px);
    margin-bottom: 18px;
}

.about-hero p {
    font-size: 18px;
    line-height: 1.7;
    color: #f5f5f5;
}

.about-container {
    width: min(1150px, 92%);
    margin: auto;
}

.about-section {
    padding: 75px 0;
}

.section-heading {
    text-align: center;
    margin-bottom: 45px;
}

.section-heading span {
    color: var(--primary);
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 2px;
    font-size: 13px;
}

.section-heading h2 {
    font-size: 34px;
    margin: 12px 0;
}

.section-heading p {
    color: #65705d;
    line-height: 1.7;
    max-width: 650px;
    margin: auto;
}

.about-intro {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 45px;
    align-items: center;
}

.about-image img {
    width: 100%;
    height: 360px;
    object-fit: cover;
    border-radius: 18px;
    box-shadow: 0 12px 30px rgba(0,0,0,.12);
}

.about-text h2 {
    font-size: 32px;
    margin-bottom: 18px;
}

.about-text p {
    color: #65705d;
    line-height: 1.9;
    margin-bottom: 15px;
}

.about-highlight {
    background: var(--white);
    border-left: 5px solid var(--primary);
    padding: 18px;
    border-radius: 8px;
    margin-top: 20px;
    line-height: 1.7;
}

.mission-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 25px;
}

.mission-card {
    background: white;
    padding: 35px;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,.06);
    transition: .3s;
}

.mission-card:hover {
    transform: translateY(-7px);
}

.mission-icon {
    width: 65px;
    height: 65px;
    border-radius: 15px;
    background: var(--accent);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    margin-bottom: 20px;
}

.mission-card h3 {
    font-size: 23px;
    margin-bottom: 12px;
}

.mission-card p {
    color: #65705d;
    line-height: 1.8;
}

.features-section {
    background: #edf1df;
}

.features-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.feature-card {
    background: white;
    padding: 28px 22px;
    border-radius: 14px;
    text-align: center;
    transition: .3s;
}

.feature-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 10px 25px rgba(0,0,0,.08);
}

.feature-icon {
    font-size: 35px;
    margin-bottom: 15px;
}

.feature-card h3 {
    margin-bottom: 12px;
    font-size: 19px;
}

.feature-card p {
    color: #65705d;
    font-size: 14px;
    line-height: 1.7;
}

.benefits-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}

.benefit {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    background: white;
    padding: 20px;
    border-radius: 12px;
}

.benefit-icon {
    background: var(--accent);
    min-width: 42px;
    height: 42px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    font-size: 20px;
}

.benefit h3 {
    font-size: 17px;
    margin-bottom: 7px;
}

.benefit p {
    color: #65705d;
    line-height: 1.6;
    font-size: 14px;
}

.about-cta {
    padding: 65px 20px;
    background: var(--primary);
    text-align: center;
    color: white;
}

.about-cta h2 {
    font-size: 32px;
    margin-bottom: 15px;
}

.about-cta p {
    margin-bottom: 25px;
    line-height: 1.7;
}

.about-btn {
    display: inline-block;
    background: var(--accent);
    color: var(--dark);
    text-decoration: none;
    padding: 14px 30px;
    border-radius: 8px;
    font-weight: bold;
    transition: .3s;
}

.about-btn:hover {
    background: white;
    transform: translateY(-3px);
}

/* RESPONSIVE */
@media (max-width: 768px) {
    .about-intro,
    .mission-grid,
    .features-grid,
    .benefits-grid {
        grid-template-columns: 1fr;
    }

    .about-section {
        padding: 50px 0;
    }

    .about-hero {
        min-height: 320px;
    }

    .section-heading h2,
    .about-text h2 {
        font-size: 27px;
    }

    .about-image img {
        height: 260px;
    }
}
</style>

<div class="about-page">

    <!-- HERO SECTION -->
    <section class="about-hero">
        <div class="about-hero-content">
            <h1>About CampusRide</h1>
            <p>
                Making campus transportation smarter, safer and more convenient.
                Connecting students, routes and campus journeys through one platform.
            </p>
        </div>
    </section>

    <!-- INTRODUCTION -->
    <section class="about-section">
        <div class="about-container about-intro">

            <div class="about-image">
                <img
                    src="https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=1000&q=85"
                    alt="Campus transportation bus">
            </div>

            <div class="about-text">
                <span style="color:var(--primary);font-weight:bold;letter-spacing:2px;">
                    WHO WE ARE
                </span>

                <h2>Transforming Campus Transportation</h2>

                <p>
                    CampusRide is a smart campus transportation and fleet
                    management platform designed to make everyday campus
                    travel easier and more organized.
                </p>

                <p>
                    Our platform aims to connect students and campus
                    transportation services through a single digital system.
                    Users can explore available routes, view vehicle
                    information and access transportation updates.
                </p>

                <div class="about-highlight">
                    <strong>Our goal:</strong> To create a convenient,
                    transparent and technology-driven campus travel
                    experience for everyone.
                </div>
            </div>

        </div>
    </section>

    <!-- MISSION AND VISION -->
    <section class="about-section" style="background:#f2f5e9;">
        <div class="about-container">

            <div class="section-heading">
                <span>OUR PURPOSE</span>
                <h2>Mission & Vision</h2>
                <p>
                    Building a better transportation experience through
                    technology and innovation.
                </p>
            </div>

            <div class="mission-grid">

                <div class="mission-card">
                    <div class="mission-icon">🎯</div>
                    <h3>Our Mission</h3>
                    <p>
                        To simplify campus transportation by providing
                        an accessible digital platform for route discovery,
                        vehicle information and travel updates.
                    </p>
                </div>

                <div class="mission-card">
                    <div class="mission-icon">🌍</div>
                    <h3>Our Vision</h3>
                    <p>
                        To build a smarter and more connected campus
                        transportation ecosystem that improves convenience,
                        coordination and the overall travel experience.
                    </p>
                </div>

            </div>
        </div>
    </section>

    <!-- FEATURES -->
    <section class="about-section features-section">
        <div class="about-container">

            <div class="section-heading">
                <span>WHAT WE OFFER</span>
                <h2>Smart Transportation Features</h2>
                <p>
                    Explore the services planned for a convenient campus
                    transportation experience.
                </p>
            </div>

            <div class="features-grid">

                <div class="feature-card">
                    <div class="feature-icon">🚌</div>
                    <h3>Vehicle Information</h3>
                    <p>
                        Explore campus transportation vehicles and
                        view their available details.
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">📍</div>
                    <h3>Route Information</h3>
                    <p>
                        Find routes and understand the stops connected
                        to your campus journey.
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">🛰️</div>
                    <h3>Bus Tracking</h3>
                    <p>
                        Access vehicle tracking information when
                        tracking services are available.
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">👥</div>
                    <h3>User Friendly</h3>
                    <p>
                        A simple interface designed to help students
                        access transportation information easily.
                    </p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">⚙️</div>
                    <h3>Fleet Management</h3>
                    <p>
                        Support organized transportation and
                        vehicle management for campus operations.
                    </p>
                </div>

            </div>
        </div>
    </section>

    <!-- BENEFITS -->
    <section class="about-section">
        <div class="about-container">

            <div class="section-heading">
                <span>WHY CAMPUSRIDE</span>
                <h2>Designed for Better Journeys</h2>
                <p>
                    A digital approach to making campus transportation
                    more accessible and organized.
                </p>
            </div>

            <div class="benefits-grid">

                <div class="benefit">
                    <div class="benefit-icon">✓</div>
                    <div>
                        <h3>Convenience</h3>
                        <p>Access important transportation information in one place.</p>
                    </div>
                </div>

                <div class="benefit">
                    <div class="benefit-icon">✓</div>
                    <div>
                        <h3>Better Accessibility</h3>
                        <p>Make route and vehicle information easier to find.</p>
                    </div>
                </div>

                <div class="benefit">
                    <div class="benefit-icon">✓</div>
                    <div>
                        <h3>Time Management</h3>
                        <p>Help users plan their journeys with available route information.</p>
                    </div>
                </div>

                <div class="benefit">
                    <div class="benefit-icon">✓</div>
                    <div>
                        <h3>Digital Management</h3>
                        <p>Support organized transportation information and services.</p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- CALL TO ACTION -->
    <section class="about-cta">
        <h2>Your Campus Journey Starts Here!</h2>
        <p>
            Discover campus routes and explore the transportation
            services available through CampusRide.
        </p>

        <a href="routes.php" class="about-btn">
            Explore Routes →
        </a>
    </section>

</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
