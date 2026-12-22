
<?php
$pageTitle = "Home | CampusRide";

$baseUrl = "/Campus_Ride";
$busImage = $baseUrl . "/uploads/vehicles/bus1.jpeg";

$databaseError = "";
$popularRoutes = [];
$featuredVehicles = [];
$announcements = [];
$routeCount = 0;
$vehicleCount = 0;
$tripCount = 0;

try {
    require_once __DIR__ . '/config/database.php';

    $popularRoutes = $pdo->query(
        "SELECT id, route_code AS code, route_name AS name,
                start_location AS start_location, end_location AS end_location,
                distance_km, estimated_minutes, fare, status
         FROM routes
         WHERE status = 'active'
         ORDER BY id ASC
         LIMIT 6"
    )->fetchAll();

    $featuredVehicles = $pdo->query(
        "SELECT v.id, v.vehicle_number, v.vehicle_name, v.vehicle_type,
                v.registration_number, v.capacity, v.status, v.image,
                r.route_name
         FROM vehicles v
         LEFT JOIN routes r ON r.id = v.route_id
         ORDER BY v.id ASC
         LIMIT 6"
    )->fetchAll();

    $announcements = $pdo->query(
        "SELECT title, message, published_at
         FROM announcements
         WHERE status = 'published'
           AND (published_at IS NULL OR published_at <= NOW())
         ORDER BY COALESCE(published_at, created_at) DESC
         LIMIT 5"
    )->fetchAll();

    $routeCount = (int) $pdo->query("SELECT COUNT(*) FROM routes")->fetchColumn();
    $vehicleCount = (int) $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
    $tripCount = (int) $pdo->query("SELECT COUNT(*) FROM trips")->fetchColumn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $databaseError = "Transportation information is temporarily unavailable.";
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
:root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --background: #FBF9CA;
    --dark: #263522;
    --white: #ffffff;
}

/* GENERAL */
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: var(--background);
    font-family: 'Segoe UI', Arial, sans-serif;
}

a {
    text-decoration: none;
}

.container {
    width: 90%;
    max-width: 1200px;
    margin: auto;
}

/* HERO SECTION */
.hero-section {
    position: relative;
    width: 100%;
    min-height: 620px;
    display: flex;
    align-items: center;
    overflow: hidden;
    background: var(--dark);
}

/* FULL WIDTH BUS IMAGE */
.hero-bus-image {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center 55%;
    z-index: 1;
}

/* DARK OVERLAY */
.hero-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(
        90deg,
        rgba(25, 39, 23, 0.94) 0%,
        rgba(25, 39, 23, 0.78) 40%,
        rgba(25, 39, 23, 0.30) 100%
    );
    z-index: 2;
}

.hero-content {
    position: relative;
    z-index: 3;
    width: 90%;
    max-width: 1200px;
    margin: auto;
    padding: 100px 0;
    color: white;
}

.hero-tag {
    display: inline-block;
    background: rgba(242, 240, 152, 0.18);
    color: var(--accent);
    padding: 10px 18px;
    border-radius: 30px;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 20px;
}

.hero-content h1 {
    max-width: 650px;
    font-size: clamp(38px, 5vw, 65px);
    line-height: 1.15;
    margin: 0 0 20px;
}

.hero-content h1 span {
    color: var(--accent);
}

.hero-content p {
    max-width: 570px;
    font-size: 17px;
    line-height: 1.8;
    color: #eeeeee;
    margin-bottom: 30px;
}

.hero-buttons {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
}

.btn-primary,
.btn-outline {
    display: inline-block;
    padding: 14px 25px;
    border-radius: 8px;
    font-weight: 600;
    transition: 0.3s;
}

.btn-primary {
    background: var(--accent);
    color: var(--dark);
}

.btn-primary:hover {
    background: white;
    transform: translateY(-3px);
}

.btn-outline {
    border: 2px solid white;
    color: white;
}

.btn-outline:hover {
    background: white;
    color: var(--dark);
}

/* QUICK SEARCH */
.search-section {
    position: relative;
    z-index: 5;
    margin-top: -45px;
}

.search-box {
    background: white;
    padding: 28px;
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.12);
}

.search-box h2 {
    color: var(--dark);
    font-size: 23px;
    margin: 0 0 20px;
}

.search-form {
    display: grid;
    grid-template-columns: repeat(3, 1fr) auto;
    gap: 15px;
}

.search-form input {
    width: 100%;
    padding: 14px;
    border: 1px solid #ddd;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
}

.search-form input:focus {
    border-color: var(--primary);
}

.search-form button {
    border: none;
    background: var(--primary);
    color: white;
    padding: 14px 24px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
}

.search-form button:hover {
    background: var(--dark);
}

/* SECTION COMMON */
.section {
    padding: 85px 0;
}

.section-heading {
    text-align: center;
    margin-bottom: 45px;
}

.section-heading h2 {
    font-size: 34px;
    color: var(--dark);
    margin-bottom: 12px;
}

.section-heading p {
    color: #666;
    font-size: 16px;
}

/* SERVICES */
.services-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.service-card {
    background: white;
    padding: 35px 25px;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
    transition: 0.3s;
}

.service-card:hover {
    transform: translateY(-7px);
}

.service-icon {
    width: 70px;
    height: 70px;
    margin: auto auto 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #edf2e8;
    border-radius: 50%;
    font-size: 32px;
}

.service-card h3 {
    color: var(--dark);
    margin-bottom: 12px;
}

.service-card p {
    color: #666;
    line-height: 1.7;
}

/* ABOUT SECTION */
.about-section {
    background: #f4f3d5;
}

.about-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 50px;
    align-items: center;
}

.about-image-wrapper {
    width: 100%;
    min-height: 350px;
    background: white;
    padding: 12px;
    border-radius: 18px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.10);
    overflow: hidden;
}

.about-image {
    width: 100%;
    height: 100%;
    min-height: 350px;
    max-height: 430px;
    object-fit: contain;
    display: block;
    border-radius: 12px;
}

.about-content h2 {
    font-size: 35px;
    color: var(--dark);
    margin-bottom: 20px;
}

.about-content p {
    color: #555;
    line-height: 1.9;
    margin-bottom: 18px;
}

.about-list {
    list-style: none;
    padding: 0;
}

.about-list li {
    margin-bottom: 14px;
    color: var(--dark);
    font-weight: 500;
}

/* HOW IT WORKS */
.steps-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.step-card {
    text-align: center;
    padding: 30px 20px;
}

.step-number {
    width: 65px;
    height: 65px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: auto auto 20px;
    border-radius: 50%;
    background: var(--primary);
    color: white;
    font-size: 25px;
    font-weight: bold;
}

.step-card h3 {
    color: var(--dark);
}

.step-card p {
    color: #666;
    line-height: 1.7;
}

/* POPULAR ROUTES */
.routes-section {
    background: #f4f3d5;
}

.routes-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.route-card {
    background: white;
    border-radius: 14px;
    padding: 25px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.06);
    transition: 0.3s;
}

.route-card:hover {
    transform: translateY(-6px);
}

.route-code {
    display: inline-block;
    background: #edf2e8;
    color: var(--primary);
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.route-card h3 {
    color: var(--dark);
    margin: 18px 0;
}

.route-location {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 0;
    border-bottom: 1px solid #eee;
    color: #555;
    font-size: 14px;
}

.route-info {
    display: flex;
    justify-content: space-between;
    margin-top: 20px;
    color: var(--primary);
    font-weight: 600;
    font-size: 13px;
}

.route-link {
    display: block;
    text-align: center;
    background: var(--primary);
    color: white;
    padding: 12px;
    border-radius: 8px;
    margin-top: 22px;
    font-weight: 600;
}

.route-link:hover {
    background: var(--dark);
}

/* FEATURES */
.features-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
}

.feature-card {
    text-align: center;
    padding: 25px 15px;
}

.feature-icon {
    font-size: 38px;
    margin-bottom: 15px;
}

.feature-card h3 {
    color: var(--dark);
    font-size: 18px;
}

.feature-card p {
    color: #666;
    line-height: 1.6;
    font-size: 14px;
}

/* CTA */
.cta-section {
    background: var(--primary);
    padding: 70px 20px;
    text-align: center;
    color: white;
}

.cta-section h2 {
    font-size: 35px;
    margin-bottom: 15px;
}

.cta-section p {
    margin-bottom: 25px;
    font-size: 16px;
    line-height: 1.7;
}

/* RESPONSIVE */
@media (max-width: 900px) {
    .search-form {
        grid-template-columns: 1fr 1fr;
    }

    .services-grid,
    .routes-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .features-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .about-grid {
        gap: 30px;
    }
}

@media (max-width: 650px) {
    .hero-section {
        min-height: 600px;
    }

    .hero-bus-image {
        object-position: center;
    }

    .hero-overlay {
        background: rgba(25, 39, 23, 0.72);
    }

    .hero-content {
        padding: 80px 0;
    }

    .search-form,
    .services-grid,
    .routes-grid,
    .steps-grid,
    .about-grid {
        grid-template-columns: 1fr;
    }

    .section {
        padding: 60px 0;
    }

    .section-heading h2 {
        font-size: 28px;
    }

    .about-image-wrapper,
    .about-image {
        min-height: 250px;
    }

    .features-grid {
        grid-template-columns: 1fr 1fr;
    }

    .cta-section h2 {
        font-size: 27px;
    }
}
</style>

<!-- HERO -->
<section class="hero-section">

    <img
        src="<?= htmlspecialchars($busImage, ENT_QUOTES, 'UTF-8') ?>"
        alt="CampusRide college bus"
        class="hero-bus-image"
    >

    <div class="hero-overlay"></div>

    <div class="hero-content">

        <span class="hero-tag">
            SMART CAMPUS TRANSPORTATION
        </span>

        <h1>
            Your Campus Journey,
            <span>Made Easier.</span>
        </h1>

        <p>
            Travel smarter with CampusRide. Explore college bus
            routes and stay updated with your
            campus transportation.
        </p>

        <div class="hero-buttons">
            <a href="<?= $baseUrl ?>/routes.php" class="btn-primary">
                Explore Routes →
            </a>

            <a href="<?= $baseUrl ?>/about.php" class="btn-outline">
                Discover CampusRide
            </a>
        </div>

    </div>
</section>

<!-- QUICK SEARCH -->
<section class="search-section">
    <div class="container">
        <div class="search-box">

            <h2>Find Your Bus Route</h2>

            <form action="<?= $baseUrl ?>/routes.php" method="GET"
                  class="search-form">

                <input type="text"
                       name="from"
                       placeholder="Starting location">

                <input type="text"
                       name="to"
                       placeholder="Destination">

                <input type="date"
                       name="date">

                <button type="submit">
                    Search Routes
                </button>

            </form>
        </div>
    </div>
</section>

<!-- SERVICES -->
<section class="section">
    <div class="container">

        <div class="section-heading">
            <h2>Our Services</h2>
            <p>Everything you need for a smooth campus journey.</p>
        </div>

        <div class="services-grid">

            <div class="service-card">
                <div class="service-icon">🚌</div>
                <h3>Bus Management</h3>
                <p>
                    Access campus bus information, vehicle details
                    and transportation schedules.
                </p>
            </div>

            <div class="service-card">
                <div class="service-icon">📍</div>
                <h3>Live Bus Tracking</h3>
                <p>
                    Check bus locations and follow your journey
                    through our tracking interface.
                </p>
                <a href="<?= $baseUrl ?>/track.php" class="btn-primary">
                    Track a Bus →
                </a>
            </div>

        </div>
    </div>
</section>

<!-- ABOUT -->
<section class="section about-section">
    <div class="container">

        <div class="about-grid">

            <div class="about-image-wrapper">
                <img
                    src="<?= htmlspecialchars($busImage, ENT_QUOTES, 'UTF-8') ?>"
                    alt="AITAM College Campus Bus"
                    class="about-image"
                    loading="lazy"
                >
            </div>

            <div class="about-content">

                <h2>About CampusRide</h2>

                <p>
                    CampusRide is a smart campus transportation
                    management platform designed to make student
                    travel easier, safer and more convenient.
                </p>

                <p>
                    Our platform brings bus routes, vehicle
                    information and transportation tracking together
                    in one place.
                </p>

                <ul class="about-list">
                    <li>✓ Easy access to bus route information</li>
                    <li>✓ Vehicle and driver information</li>
                    <li>✓ Simple and user-friendly interface</li>
                </ul>

                <a href="<?= $baseUrl ?>/about.php" class="btn-primary">
                    Learn More →
                </a>

            </div>

        </div>
    </div>
</section>

<!-- HOW IT WORKS -->
<section class="section">
    <div class="container">

        <div class="section-heading">
            <h2>How CampusRide Works</h2>
            <p>Two simple steps to plan your campus journey.</p>
        </div>

        <div class="steps-grid">

            <div class="step-card">
                <div class="step-number">1</div>
                <h3>Explore Routes</h3>
                <p>
                    Find available college transportation routes
                    and choose your preferred destination.
                </p>
            </div>

            <div class="step-card">
                <div class="step-number">2</div>
                <h3>Track Your Bus</h3>
                <p>
                    View bus tracking information and stay updated
                    about your campus journey.
                </p>
            </div>

        </div>
    </div>
</section>

<!-- POPULAR ROUTES -->
<section class="section routes-section">
    <div class="container">

        <div class="section-heading">
            <h2>Popular Bus Routes</h2>
            <p>Explore some of the commonly used campus routes.</p>
        </div>

        <div class="routes-grid">

            <?php if ($databaseError !== ""): ?>
                <p><?= htmlspecialchars($databaseError) ?></p>
            <?php elseif (!$popularRoutes): ?>
                <p>No records available.</p>
            <?php else: ?>
            <?php foreach ($popularRoutes as $route): ?>

                <div class="route-card">

                    <span class="route-code">
                        <?= htmlspecialchars($route['code']) ?>
                    </span>

                    <h3>
                        <?= htmlspecialchars($route['name']) ?>
                    </h3>

                    <div class="route-location">
                        <span>📍 From</span>
                        <strong>
                            <?= htmlspecialchars($route['start_location']) ?>
                        </strong>
                    </div>

                    <div class="route-location">
                        <span>🏁 To</span>
                        <strong>
                            <?= htmlspecialchars($route['end_location']) ?>
                        </strong>
                    </div>

                    <div class="route-info">
                        <span>
                            <?= $route['distance_km'] !== null ? htmlspecialchars((string)$route['distance_km']) . ' KM' : 'Distance unavailable' ?>
                        </span>

                        <span>
                            <?= $route['estimated_minutes'] !== null ? htmlspecialchars((string)$route['estimated_minutes']) . ' Minutes' : 'Time unavailable' ?>
                        </span>
                    </div>

                    <a href="<?= $baseUrl ?>/routes.php"
                       class="route-link">
                        View Route →
                    </a>

                </div>

            <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </div>
</section>

<!-- DATABASE SUMMARY -->
<section class="section">
    <div class="container">
        <div class="section-heading">
            <h2>Transportation Summary</h2>
            <p>Current records from the CampusRide database.</p>
        </div>
        <div class="routes-grid">
            <div class="route-card"><span class="route-code">ROUTES</span><h3><?= (int)$routeCount ?></h3></div>
            <div class="route-card"><span class="route-code">VEHICLES</span><h3><?= (int)$vehicleCount ?></h3></div>
            <div class="route-card"><span class="route-code">TRIPS</span><h3><?= (int)$tripCount ?></h3></div>
        </div>
    </div>
</section>

<!-- DATABASE VEHICLES AND ANNOUNCEMENTS -->
<section class="section routes-section">
    <div class="container">
        <div class="section-heading">
            <h2>Fleet and Announcements</h2>
            <p>Actual vehicles and published updates recorded in CampusRide.</p>
        </div>
        <div class="routes-grid">
            <?php if (!$featuredVehicles): ?>
                <p>No vehicle records available.</p>
            <?php else: ?>
                <?php foreach ($featuredVehicles as $vehicle): ?>
                    <div class="route-card">
                        <span class="route-code"><?= htmlspecialchars($vehicle['vehicle_number']) ?></span>
                        <h3><?= htmlspecialchars($vehicle['vehicle_name']) ?></h3>
                        <div class="route-location"><span>Type</span><strong><?= htmlspecialchars(ucfirst($vehicle['vehicle_type'] ?? 'Not available')) ?></strong></div>
                        <div class="route-location"><span>Route</span><strong><?= htmlspecialchars($vehicle['route_name'] ?: 'Not assigned') ?></strong></div>
                        <div class="route-info"><span>Capacity: <?= (int)$vehicle['capacity'] ?></span><span>Status: <?= htmlspecialchars(ucfirst($vehicle['status'])) ?></span></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php if ($announcements): ?>
            <div style="margin-top:30px;">
                <?php foreach ($announcements as $announcement): ?>
                    <div class="route-card" style="margin-bottom:12px;">
                        <h3><?= htmlspecialchars($announcement['title']) ?></h3>
                        <p><?= nl2br(htmlspecialchars($announcement['message'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="margin-top:20px;">No announcements available.</p>
        <?php endif; ?>
    </div>
</section>

<!-- FEATURES -->
<section class="section">
    <div class="container">

        <div class="section-heading">
            <h2>Why Choose CampusRide?</h2>
            <p>Designed to simplify your everyday campus transportation.</p>
        </div>

        <div class="features-grid">

            <div class="feature-card">
                <div class="feature-icon">🚌</div>
                <h3>Easy Transportation</h3>
                <p>Access bus details and route information easily.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">🗺️</div>
                <h3>Route Information</h3>
                <p>Explore routes and plan your journey conveniently.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <h3>Simple Interface</h3>
                <p>Use a clean and user-friendly transportation platform.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon">🔔</div>
                <h3>Updates</h3>
                <p>Stay informed about transportation updates.</p>
            </div>

        </div>
    </div>
</section>

<!-- CALL TO ACTION -->
<section class="cta-section">
    <div class="container">

        <h2>Ready to Make Your Journey Easier?</h2>

        <p>
            Discover your campus bus routes and experience
            convenient transportation with CampusRide.
        </p>

        <a href="<?= $baseUrl ?>/routes.php" class="btn-primary">
            Get Started →
        </a>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
