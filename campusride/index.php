
<?php
$pageTitle = "Home | CampusRide - Smart Campus Transportation";

require_once __DIR__ . '/includes/header.php';

?>

<style>

/* =====================================
   CAMPUSRIDE HOMEPAGE
===================================== */

:root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --background: #FBF9CA;
    --dark: #35452D;
    --text: #59634F;
    --white: #FFFFFF;
}

/* GENERAL */

* {
    box-sizing: border-box;
}

.home-section {
    width: 100%;
    overflow: hidden;
}

.section-container {
    width: 92%;
    max-width: 1200px;
    margin: auto;
}

.section-label {
    color: var(--primary);
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
}

.section-title {
    font-size: 34px;
    color: var(--dark);
    margin: 12px 0;
    font-weight: 800;
}

.section-description {
    font-size: 14px;
    color: var(--text);
    line-height: 1.8;
}

/* =====================================
   HERO SECTION
===================================== */

.hero-section {
    min-height: 570px;
    background: linear-gradient(
        90deg,
        rgba(35, 54, 29, 0.92),
        rgba(53, 69, 45, 0.70),
        rgba(53, 69, 45, 0.12)
    ),
    url("https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=1800&q=85");

    background-size: cover;
    background-position: center;
    display: flex;
    align-items: center;
}

.hero-content {
    width: 92%;
    max-width: 1200px;
    margin: auto;
    padding: 90px 0;
}

.hero-text {
    max-width: 650px;
}

.hero-tag {
    display: inline-block;
    background: rgba(242, 240, 152, 0.18);
    color: var(--accent);
    padding: 10px 17px;
    border-radius: 30px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
    margin-bottom: 25px;
    border: 1px solid rgba(242, 240, 152, 0.3);
}

.hero-text h1 {
    color: var(--white);
    font-size: clamp(38px, 5vw, 62px);
    font-weight: 800;
    line-height: 1.16;
    margin-bottom: 22px;
}

.hero-text h1 span {
    color: var(--accent);
}

.hero-text p {
    color: #E9EEDF;
    font-size: 16px;
    line-height: 1.9;
    max-width: 550px;
    margin-bottom: 32px;
}

.hero-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
}

.hero-primary-btn {
    display: inline-block;
    background: var(--accent);
    color: var(--dark);
    padding: 15px 25px;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 800;
    transition: 0.3s;
}

.hero-primary-btn:hover {
    background: var(--secondary);
    transform: translateY(-3px);
}

.hero-outline-btn {
    display: inline-block;
    border: 1px solid white;
    color: white;
    padding: 14px 24px;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 700;
    transition: 0.3s;
}

.hero-outline-btn:hover {
    background: white;
    color: var(--dark);
}

/* =====================================
   QUICK SEARCH SECTION
===================================== */

.search-section {
    position: relative;
    margin-top: -45px;
    z-index: 5;
}

.search-card {
    width: 92%;
    max-width: 1100px;
    margin: auto;
    background: var(--white);
    padding: 28px;
    border-radius: 16px;
    box-shadow: 0 12px 40px rgba(53, 69, 45, 0.12);
}

.search-card h3 {
    font-size: 19px;
    color: var(--dark);
    margin-bottom: 20px;
}

.search-form {
    display: grid;
    grid-template-columns: repeat(3, 1fr) auto;
    gap: 15px;
    align-items: end;
}

.search-field label {
    display: block;
    color: var(--text);
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 9px;
}

.search-field input,
.search-field select {
    width: 100%;
    padding: 14px;
    border: 1px solid #E3E8DA;
    background: #FAFBF7;
    color: var(--dark);
    border-radius: 8px;
    outline: none;
    font-size: 13px;
    font-family: inherit;
}

.search-field input:focus,
.search-field select:focus {
    border-color: var(--primary);
}

.search-button {
    padding: 14px 24px;
    border: none;
    background: var(--primary);
    color: white;
    border-radius: 8px;
    font-weight: 700;
    font-size: 13px;
    cursor: pointer;
    transition: 0.3s;
}

.search-button:hover {
    background: var(--dark);
}

/* =====================================
   SERVICES SECTION
===================================== */

.services-section {
    padding: 100px 0 85px;
    background: var(--white);
}

.center-heading {
    text-align: center;
    margin-bottom: 45px;
}

.services-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 22px;
}

.service-card {
    padding: 30px 22px;
    background: #FAFBF7;
    border: 1px solid #EDF0E7;
    border-radius: 14px;
    transition: 0.3s;
}

.service-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 12px 30px rgba(53, 69, 45, 0.09);
    border-color: var(--secondary);
}

.service-icon {
    width: 55px;
    height: 55px;
    background: var(--background);
    color: var(--primary);
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
    margin-bottom: 22px;
}

.service-card h3 {
    font-size: 17px;
    color: var(--dark);
    margin-bottom: 12px;
}

.service-card p {
    color: var(--text);
    font-size: 13px;
    line-height: 1.8;
    margin-bottom: 15px;
}

.service-card a {
    color: var(--primary);
    font-size: 12px;
    font-weight: 800;
}

/* =====================================
   ABOUT SECTION
===================================== */

.about-section {
    padding: 85px 0;
    background: var(--background);
}

.about-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 65px;
    align-items: center;
}

.about-image {
    height: 390px;
    border-radius: 18px;
    background-image: url("https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1000&q=85");
    background-size: cover;
    background-position: center;
    box-shadow: 15px 15px 0 var(--secondary);
}

.about-content h2 {
    font-size: 36px;
    line-height: 1.3;
    color: var(--dark);
    margin: 14px 0 20px;
}

.about-content p {
    font-size: 14px;
    line-height: 1.9;
    color: var(--text);
    margin-bottom: 20px;
}

.about-points {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin: 25px 0;
}

.about-point {
    font-size: 13px;
    color: var(--dark);
    font-weight: 700;
}

.about-point span {
    color: var(--primary);
    margin-right: 7px;
}

/* =====================================
   STATS SECTION
===================================== */

.stats-section {
    padding: 65px 0;
    background: var(--primary);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    text-align: center;
    gap: 20px;
}

.stat-item h2 {
    color: var(--accent);
    font-size: 38px;
    font-weight: 800;
    margin-bottom: 10px;
}

.stat-item p {
    color: white;
    font-size: 13px;
    font-weight: 600;
}

/* =====================================
   POPULAR ROUTES
===================================== */

.routes-section {
    padding: 90px 0;
    background: #FFFFFF;
}

.routes-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.route-card {
    border: 1px solid #E9EDDF;
    border-radius: 14px;
    overflow: hidden;
    background: white;
    transition: 0.3s;
}

.route-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 30px rgba(53, 69, 45, 0.1);
}

.route-image {
    height: 190px;
    background-size: cover;
    background-position: center;
}

.route-image.one {
    background-image: url("https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=800&q=80");
}

.route-image.two {
    background-image: url("https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=800&q=80");
}

.route-image.three {
    background-image: url("https://images.unsplash.com/photo-1494515843206-f3117d3f51b7?auto=format&fit=crop&w=800&q=80");
}

.route-details {
    padding: 22px;
}

.route-label {
    display: inline-block;
    background: var(--background);
    color: var(--primary);
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
    margin-bottom: 13px;
}

.route-details h3 {
    font-size: 18px;
    color: var(--dark);
    margin-bottom: 12px;
}

.route-details p {
    color: var(--text);
    font-size: 12px;
    line-height: 1.8;
    margin-bottom: 17px;
}

.route-link {
    color: var(--primary);
    font-size: 13px;
    font-weight: 800;
}

/* =====================================
   WHY CHOOSE US
===================================== */

.why-section {
    padding: 85px 0;
    background: #F7F8F2;
}

.why-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.why-card {
    padding: 28px;
    border-radius: 13px;
    background: white;
    border: 1px solid #E9EDDF;
}

.why-card h3 {
    color: var(--dark);
    font-size: 17px;
    margin: 15px 0 10px;
}

.why-card p {
    color: var(--text);
    font-size: 13px;
    line-height: 1.8;
}

/* =====================================
   CALL TO ACTION
===================================== */

.cta-section {
    padding: 75px 20px;
    background: var(--background);
}

.cta-content {
    max-width: 800px;
    text-align: center;
    margin: auto;
}

.cta-content h2 {
    color: var(--dark);
    font-size: 35px;
    margin-bottom: 15px;
}

.cta-content p {
    color: var(--text);
    font-size: 14px;
    line-height: 1.8;
    margin-bottom: 25px;
}

/* =====================================
   RESPONSIVE DESIGN
===================================== */

@media(max-width: 950px) {

    .services-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .search-form {
        grid-template-columns: repeat(2, 1fr);
    }

    .about-grid {
        gap: 35px;
    }

    .routes-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 650px) {

    .hero-section {
        min-height: 530px;
    }

    .hero-text h1 {
        font-size: 39px;
    }

    .hero-text p {
        font-size: 14px;
    }

    .search-section {
        margin-top: -25px;
    }

    .search-card {
        padding: 22px;
    }

    .search-form {
        grid-template-columns: 1fr;
    }

    .services-section,
    .routes-section,
    .about-section,
    .why-section {
        padding: 65px 0;
    }

    .section-title,
    .about-content h2 {
        font-size: 28px;
    }

    .services-grid,
    .routes-grid,
    .why-grid {
        grid-template-columns: 1fr;
    }

    .about-grid {
        grid-template-columns: 1fr;
    }

    .about-image {
        height: 280px;
    }

    .stats-grid {
        grid-template-columns: repeat(2, 1fr);
        row-gap: 35px;
    }

    .stat-item h2 {
        font-size: 30px;
    }

    .about-points {
        grid-template-columns: 1fr;
    }

    .cta-content h2 {
        font-size: 28px;
    }
}

</style>


<!-- =====================================
     HERO SECTION
===================================== -->

<section class="hero-section home-section">

    <div class="hero-content">

        <div class="hero-text">

            <div class="hero-tag">
                SMART CAMPUS TRANSPORTATION
            </div>

            <h1>
                Your Campus Journey,
                <span>Simplified.</span>
            </h1>

            <p>
                Experience smarter campus transportation with CampusRide.
                Explore routes and stay connected with your
                campus transportation services.
            </p>

            <div class="hero-buttons">

                <a href="routes.php" class="hero-primary-btn">
                    Explore Routes →
                </a>

            </div>

        </div>

    </div>

</section>


<!-- =====================================
     QUICK ROUTE SEARCH
===================================== -->

<section class="search-section home-section">

    <div class="search-card">

        <h3>Find Your Campus Ride</h3>

        <form action="routes.php" method="GET" class="search-form">

            <div class="search-field">

                <label for="from">Pickup Location</label>

                <input
                    type="text"
                    id="from"
                    name="from"
                    placeholder="Enter pickup location"
                >

            </div>

            <div class="search-field">

                <label for="to">Destination</label>

                <input
                    type="text"
                    id="to"
                    name="to"
                    placeholder="Enter destination"
                >

            </div>

            <div class="search-field">

                <label for="travel_date">Travel Date</label>

                <input
                    type="date"
                    id="travel_date"
                    name="travel_date"
                    min="<?php echo date('Y-m-d'); ?>"
                >

            </div>

            <button type="submit" class="search-button">
                Search Routes
            </button>

        </form>

    </div>

</section>


<!-- =====================================
     OUR SERVICES
===================================== -->

<section class="services-section home-section">

    <div class="section-container">

        <div class="section-heading">

            <span>WHAT WE OFFER</span>

            <h2>Our Transportation Services</h2>

            <p>
                Everything you need for a smooth and convenient campus journey.
            </p>

        </div>

        <div class="services-grid">

            <div class="service-card">

                <div class="service-icon">🚌</div>

                <h3>Bus Services</h3>

                <p>
                    Explore available campus buses and transportation facilities.
                </p>

                <a href="vehicles.php">Explore Vehicles →</a>

            </div>


            <div class="service-card">

                <div class="service-icon">📍</div>

                <h3>Live Bus Tracking</h3>

                <p>
                    Check bus locations and monitor your campus transportation.
                </p>

                <a href="track.php">Track Your Bus →</a>

            </div>



            <div class="service-card">

                <div class="service-icon">🗺️</div>

                <h3>Route Information</h3>

                <p>
                    Discover campus routes, stops and transportation schedules.
                </p>

                <a href="routes.php">View Routes →</a>

            </div>

        </div>

    </div>

</section>


<!-- =====================================
     ABOUT CAMPUSRIDE
===================================== -->

<section class="about-section home-section">

    <div class="section-container">

        <div class="about-grid">

            <div class="about-image"></div>

            <div class="about-content">

                <span class="section-label">
                    ABOUT CAMPUSRIDE
                </span>

                <h2>
                    Making Campus Transportation Smarter and Easier
                </h2>

                <p>
                    CampusRide is a smart campus transportation platform
                    designed to simplify the way students and campus
                    communities access transportation services.
                </p>

                <p>
                    CampusRide brings essential transportation
                    information together through route discovery
                    and bus tracking.
                </p>

                <div class="about-points">

                    <div class="about-point">
                        <span>✓</span> Convenient Route Access
                    </div>

                    <div class="about-point">
                        <span>✓</span> Smart Bus Tracking
                    </div>

                    <div class="about-point">
                        <span>✓</span> User-Friendly Platform
                    </div>

                </div>

                <a href="about.php" class="btn-primary">
                    Learn More About Us
                </a>

            </div>

        </div>

    </div>

</section>


<!-- =====================================
     STATISTICS
===================================== -->

<section class="stats-section home-section">

    <div class="section-container">

        <div class="stats-grid">

            <div class="stat-item">
                <h2>Smart</h2>
                <p>Transportation Platform</p>
            </div>

            <div class="stat-item">
                <h2>Live</h2>
                <p>Bus Tracking Concept</p>
            </div>

            <div class="stat-item">
                <h2>One</h2>
                <p>Connected Platform</p>
            </div>

        </div>

    </div>

</section>


<!-- =====================================
     POPULAR ROUTES
===================================== -->

<section class="routes-section home-section">

    <div class="section-container">

        <div class="section-heading">

            <span>EXPLORE TRANSPORTATION</span>

            <h2>Popular Campus Routes</h2>

            <p>
                Discover transportation routes and plan your campus journey.
            </p>

        </div>

        <div class="routes-grid">

            <div class="route-card">

                <div class="route-image one"></div>

                <div class="route-details">

                    <span class="route-label">CAMPUS ROUTE</span>

                    <h3>Campus Main Route</h3>

                    <p>
                        Explore the main transportation route serving
                        important campus locations.
                    </p>

                    <a href="routes.php" class="route-link">
                        View Route Details →
                    </a>

                </div>

            </div>


            <div class="route-card">

                <div class="route-image two"></div>

                <div class="route-details">

                    <span class="route-label">STUDENT ROUTE</span>

                    <h3>Student Pickup Route</h3>

                    <p>
                        Find pickup and drop-off information for
                        student transportation.
                    </p>

                    <a href="routes.php" class="route-link">
                        View Route Details →
                    </a>

                </div>

            </div>


            <div class="route-card">

                <div class="route-image three"></div>

                <div class="route-details">

                    <span class="route-label">CAMPUS CONNECT</span>

                    <h3>Campus Connection</h3>

                    <p>
                        Discover routes connecting campus facilities
                        and nearby destinations.
                    </p>

                    <a href="routes.php" class="route-link">
                        View Route Details →
                    </a>

                </div>

            </div>

        </div>

        <div style="text-align:center; margin-top:35px;">

            <a href="routes.php" class="btn-primary">
                Explore All Routes →
            </a>

        </div>

    </div>

</section>


<!-- =====================================
     WHY CHOOSE CAMPUSRIDE
===================================== -->

<section class="why-section home-section">

    <div class="section-container">

        <div class="section-heading">

            <span>WHY CAMPUSRIDE</span>

            <h2>A Better Way to Travel</h2>

            <p>
                Designed to make campus transportation more accessible
                and convenient.
            </p>

        </div>

        <div class="why-grid">

            <div class="why-card">

                <div class="service-icon">⚡</div>

                <h3>Save Time</h3>

                <p>
                    Find transportation information and plan your journey
                    without unnecessary delays.
                </p>

            </div>


            <div class="why-card">

                <div class="service-icon">🔒</div>

                <h3>Convenient Access</h3>

                <p>
                    Access your transportation information through
                    a simple and user-friendly website.
                </p>

            </div>


            <div class="why-card">

                <div class="service-icon">📱</div>

                <h3>Anytime Access</h3>

                <p>
                    Use CampusRide from your computer, tablet or
                    smartphone.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- =====================================
     CALL TO ACTION
===================================== -->

<section class="cta-section home-section">

    <div class="cta-content">

        <span class="section-label">
            START YOUR JOURNEY
        </span>

        <h2>Ready to Experience Smarter Travel?</h2>

        <p>
            Join CampusRide and make your campus transportation
            experience easier and more convenient.
        </p>

        <a href="register.php" class="btn-primary">
            Create Your Account →
        </a>

    </div>

</section>


<?php
require_once __DIR__ . '/includes/footer.php';
?>
