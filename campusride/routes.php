
<?php
$pageTitle = "Bus Routes | CampusRide";
require_once __DIR__ . '/includes/header.php';

$routes = [];
$databaseError = "";
$searchQuery = trim($_GET['q'] ?? $_GET['from'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

try {
    require_once __DIR__ . '/config/database.php';
    $sql = "SELECT * FROM routes WHERE 1=1";
    $params = [];
    if ($searchQuery !== '') {
        $sql .= " AND (route_code LIKE ? OR route_name LIKE ? OR start_location LIKE ? OR end_location LIKE ?)";
        $term = '%' . $searchQuery . '%';
        $params = [$term, $term, $term, $term];
    }
    if ($statusFilter !== '') {
        $sql .= " AND status = ?";
        $params[] = $statusFilter;
    }
    $sql .= " ORDER BY id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $routes = $stmt->fetchAll();

    foreach ($routes as &$route) {
        $stopStmt = $pdo->prepare(
            "SELECT stop_name, arrival_time
             FROM route_stops
             WHERE route_id = ?
             ORDER BY stop_order ASC, id ASC"
        );
        $stopStmt->execute([$route['id']]);
        $route['stops'] = $stopStmt->fetchAll();
    }
    unset($route);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $databaseError = "Route information is temporarily unavailable.";
}
?>

<style>
:root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --background: #FBF9CA;
    --dark: #263522;
    --white: #ffffff;
    --muted: #687461;
}

* {
    box-sizing: border-box;
}

.routes-page {
    font-family: Arial, sans-serif;
    background: var(--background);
    color: var(--dark);
    min-height: 100vh;
}

/* HERO */

.routes-hero {
    min-height: 340px;
    padding: 75px 20px;
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    background:
        linear-gradient(rgba(35, 53, 32, .76), rgba(35, 53, 32, .76)),
        url('https://images.unsplash.com/photo-1570125909232-eb263c188f7e?auto=format&fit=crop&w=1600&q=85');
    background-position: center;
    background-size: cover;
}

.routes-hero h1 {
    font-size: clamp(35px, 5vw, 52px);
    margin-bottom: 15px;
}

.routes-hero p {
    font-size: 17px;
    line-height: 1.7;
    max-width: 650px;
    margin: auto;
}

/* CONTAINER */

.routes-container {
    width: min(1150px, 92%);
    margin: auto;
}

.routes-section {
    padding: 65px 0;
}

.routes-heading {
    text-align: center;
    margin-bottom: 35px;
}

.routes-heading span {
    color: var(--primary);
    font-size: 13px;
    font-weight: bold;
    letter-spacing: 2px;
}

.routes-heading h2 {
    font-size: 32px;
    margin: 12px 0;
}

.routes-heading p {
    color: var(--muted);
    line-height: 1.7;
}

/* SEARCH */

.route-search {
    display: flex;
    gap: 12px;
    max-width: 700px;
    margin: 0 auto 40px;
    background: white;
    padding: 12px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,.06);
}

.route-search input {
    flex: 1;
    border: none;
    outline: none;
    padding: 12px;
    font-size: 15px;
    min-width: 0;
}

.route-search button {
    background: var(--primary);
    border: none;
    color: white;
    padding: 12px 25px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
}

/* FILTERS */

.route-filters {
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 35px;
}

.filter-btn {
    border: 1px solid var(--primary);
    color: var(--primary);
    background: transparent;
    padding: 10px 22px;
    border-radius: 25px;
    cursor: pointer;
    font-weight: bold;
    transition: .3s;
}

.filter-btn.active,
.filter-btn:hover {
    background: var(--primary);
    color: white;
}

/* ROUTE CARDS */

.routes-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.route-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 7px 22px rgba(0,0,0,.07);
    transition: .3s;
}

.route-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 28px rgba(0,0,0,.12);
}

.route-card-top {
    padding: 22px;
    background: var(--primary);
    color: white;
}

.route-card-top h3 {
    font-size: 19px;
    margin-bottom: 10px;
}

.route-code {
    font-size: 12px;
    opacity: .9;
    letter-spacing: 1px;
}

.route-card-body {
    padding: 22px;
}

.route-points {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 20px;
}

.route-point {
    flex: 1;
}

.route-point small {
    display: block;
    color: #89917f;
    margin-bottom: 6px;
}

.route-point strong {
    font-size: 15px;
}

.route-arrow {
    color: var(--primary);
    font-size: 24px;
    align-self: center;
}

.route-details {
    border-top: 1px solid #edf0e8;
    border-bottom: 1px solid #edf0e8;
    padding: 15px 0;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.detail-item {
    font-size: 13px;
    color: var(--muted);
}

.detail-item strong {
    display: block;
    color: var(--dark);
    margin-top: 5px;
    font-size: 14px;
}

.stops-title {
    margin: 18px 0 12px;
    font-size: 15px;
}

.stops-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.stops-list li {
    padding: 7px 0 7px 22px;
    font-size: 13px;
    color: var(--muted);
    position: relative;
}

.stops-list li::before {
    content: "";
    position: absolute;
    left: 3px;
    top: 12px;
    width: 8px;
    height: 8px;
    background: var(--secondary);
    border-radius: 50%;
}

.stops-list li:last-child {
    color: var(--dark);
    font-weight: bold;
}

.route-card-bottom {
    padding: 0 22px 22px;
}

.route-action {
    display: block;
    text-align: center;
    text-decoration: none;
    padding: 12px;
    background: var(--accent);
    color: var(--dark);
    border-radius: 8px;
    font-weight: bold;
    transition: .3s;
}

.route-action:hover {
    background: var(--secondary);
    color: white;
}

/* NO RESULTS */

.no-results {
    display: none;
    text-align: center;
    padding: 45px 20px;
    background: white;
    border-radius: 12px;
    color: var(--muted);
    grid-column: 1 / -1;
}

/* INFORMATION */

.route-info {
    background: #edf1df;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.info-card {
    background: white;
    text-align: center;
    padding: 28px 20px;
    border-radius: 14px;
}

.info-card div {
    font-size: 34px;
    margin-bottom: 12px;
}

.info-card h3 {
    margin-bottom: 10px;
}

.info-card p {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
}

/* CTA */

.route-cta {
    padding: 60px 20px;
    text-align: center;
    background: var(--primary);
    color: white;
}

.route-cta h2 {
    font-size: 30px;
    margin-bottom: 15px;
}

.route-cta p {
    line-height: 1.7;
    margin-bottom: 25px;
}

.route-cta a {
    display: inline-block;
    background: var(--accent);
    color: var(--dark);
    padding: 13px 28px;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
}

/* RESPONSIVE */

@media (max-width: 950px) {
    .routes-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .info-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 650px) {
    .routes-grid,
    .info-grid {
        grid-template-columns: 1fr;
    }

    .route-search {
        flex-direction: column;
    }

    .route-search button {
        width: 100%;
    }

    .routes-heading h2 {
        font-size: 26px;
    }
}
</style>

<div class="routes-page">

    <!-- HERO -->
    <section class="routes-hero">
        <div>
            <h1>Explore Our Bus Routes</h1>
            <p>
                Find your campus transportation route, explore pickup
                points and plan your daily journey with CampusRide.
            </p>
        </div>
    </section>

    <!-- ROUTE LIST -->
    <section class="routes-section">
        <div class="routes-container">

            <div class="routes-heading">
                <span>TRAVEL SMARTER</span>
                <h2>Available Campus Routes</h2>
                <p>
                    Search the routes currently recorded in CampusRide.
                    Search by route name, starting point or destination.
                </p>
            </div>

            <!-- SEARCH -->
            <div class="route-search">
                <input
                    type="text"
                    id="routeSearch"
                    placeholder="Search route, starting point or destination..."
                    aria-label="Search routes">

                <button type="button" onclick="filterRoutes()">
                    Search Routes
                </button>
            </div>

            <!-- FILTER BUTTONS -->
            <div class="route-filters">
                <button class="filter-btn active" data-filter="all">All Routes</button>
                <button class="filter-btn" data-filter="active">Active Routes</button>
                <button class="filter-btn" data-filter="inactive">Inactive Routes</button>
            </div>

            <!-- ROUTE CARDS -->
            <div class="routes-grid" id="routesGrid">

                <?php if ($databaseError !== ""): ?>
                    <p><?= htmlspecialchars($databaseError) ?></p>
                <?php elseif (!$routes): ?>
                    <p>No records available.</p>
                <?php else: ?>
                <?php foreach ($routes as $route): ?>

                    <article class="route-card"
                        data-type="<?= htmlspecialchars(strtolower($route['status'])) ?>"
                        data-search="<?= htmlspecialchars(strtolower(
                            $route['route_code'] . ' ' .
                            $route['route_name'] . ' ' .
                            $route['start_location'] . ' ' .
                            $route['end_location']
                        )) ?>">

                        <div class="route-card-top"
                             style="background: var(--primary);">

                            <div class="route-code">
                                <?= htmlspecialchars($route['route_code']) ?>
                            </div>

                            <h3><?= htmlspecialchars($route['route_name']) ?></h3>

                            <span>Status: <?= htmlspecialchars(ucfirst($route['status'])) ?></span>
                        </div>

                        <div class="route-card-body">

                            <div class="route-points">
                                <div class="route-point">
                                    <small>START POINT</small>
                                    <strong><?= htmlspecialchars($route['start_location']) ?></strong>
                                </div>

                                <div class="route-arrow">→</div>

                                <div class="route-point">
                                    <small>DESTINATION</small>
                                    <strong><?= htmlspecialchars($route['end_location']) ?></strong>
                                </div>
                            </div>

                            <div class="route-details">

                                <div class="detail-item">
                                    ⏱️ Estimated Duration
                                    <strong><?= $route['estimated_minutes'] !== null ? htmlspecialchars((string)$route['estimated_minutes']) . ' Minutes' : 'Not available' ?></strong>
                                </div>

                                <div class="detail-item">
                                    📍 Distance
                                    <strong><?= $route['distance_km'] !== null ? htmlspecialchars((string)$route['distance_km']) . ' KM' : 'Not available' ?></strong>
                                </div>

                                <div class="detail-item">
                                    Fare
                                    <strong><?= $route['fare'] !== null ? htmlspecialchars((string)$route['fare']) : 'Not available' ?></strong>
                                </div>

                            </div>

                            <h4 class="stops-title">📍 Route Stops</h4>

                            <ul class="stops-list">
                                <?php if (!$route['stops']): ?>
                                    <li>No route stops available.</li>
                                <?php else: ?>
                                    <?php foreach ($route['stops'] as $stop): ?>
                                        <li>
                                            <?= htmlspecialchars($stop['stop_name']) ?>
                                            <?= $stop['arrival_time'] ? ' - ' . htmlspecialchars($stop['arrival_time']) : '' ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>

                        </div>

                    </article>

                <?php endforeach; ?>
                <?php endif; ?>

                <div class="no-results" id="noResults">
                    <h3>No Routes Found</h3>
                    <p>Try another route name or location.</p>
                </div>

            </div>
        </div>
    </section>

    <!-- INFORMATION -->
    <section class="routes-section route-info">
        <div class="routes-container">

            <div class="routes-heading">
                <span>TRAVEL INFORMATION</span>
                <h2>Plan Your Journey</h2>
                <p>
                    Keep these points in mind before using campus transportation.
                </p>
            </div>

            <div class="info-grid">

                <div class="info-card">
                    <div>🕒</div>
                    <h3>Check Timings</h3>
                    <p>
                        Review the displayed departure and return times
                        before planning your journey.
                    </p>
                </div>

                <div class="info-card">
                    <div>📍</div>
                    <h3>Know Your Stop</h3>
                    <p>
                        Check the listed pickup points and identify
                        your preferred boarding location.
                    </p>
                </div>

            </div>
        </div>
    </section>

</div>

<script>
const searchInput = document.getElementById("routeSearch");
const routeCards = document.querySelectorAll(".route-card");
const filterButtons = document.querySelectorAll(".filter-btn");
const noResults = document.getElementById("noResults");

let selectedFilter = "all";

function filterRoutes() {
    const searchValue = searchInput.value.toLowerCase().trim();
    let visibleCount = 0;

    routeCards.forEach(card => {
        const searchData = card.dataset.search || "";
        const routeType = card.dataset.type || "";

        const matchesSearch = searchData.includes(searchValue);
        const matchesFilter =
            selectedFilter === "all" || routeType === selectedFilter;

        if (matchesSearch && matchesFilter) {
            card.style.display = "";
            visibleCount++;
        } else {
            card.style.display = "none";
        }
    });

    noResults.style.display = visibleCount === 0 ? "block" : "none";
}

searchInput.addEventListener("input", filterRoutes);

filterButtons.forEach(button => {
    button.addEventListener("click", () => {
        filterButtons.forEach(btn => btn.classList.remove("active"));

        button.classList.add("active");
        selectedFilter = button.dataset.filter;

        filterRoutes();
    });
});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
