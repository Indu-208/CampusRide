
<?php
$pageTitle = "Our Vehicles | CampusRide";
require_once __DIR__ . '/includes/header.php';

$vehicles = [];
$databaseError = "";
$totalVehicles = 0;
$availableVehicles = 0;
$onTripVehicles = 0;
$maintenanceVehicles = 0;

try {
    require_once __DIR__ . '/config/database.php';
    $vehicles = $pdo->query(
        "SELECT v.id, v.vehicle_number, v.vehicle_name, v.vehicle_type,
                v.registration_number, v.capacity, v.status, v.image,
                r.route_code, r.route_name,
                d.id AS driver_id,
                u.full_name AS driver_name
         FROM vehicles v
         LEFT JOIN routes r ON r.id = v.route_id
         LEFT JOIN drivers d ON d.id = v.driver_id
         LEFT JOIN campusride_users u ON u.id = d.user_id
         ORDER BY v.id ASC"
    )->fetchAll();

    $totalVehicles = (int) $pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
    $availableVehicles = (int) $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'active'")->fetchColumn();
    $onTripVehicles = (int) $pdo->query(
        "SELECT COUNT(DISTINCT vehicle_id) FROM trips WHERE trip_status = 'ongoing'"
    )->fetchColumn();
    $maintenanceVehicles = (int) $pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'maintenance'")->fetchColumn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $databaseError = "Vehicle information is temporarily unavailable.";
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

.vehicles-page {
    font-family: Arial, sans-serif;
    background: var(--background);
    color: var(--dark);
    min-height: 100vh;
}

/* HERO */

.vehicles-hero {
    min-height: 340px;
    padding: 75px 20px;
    display: flex;
    justify-content: center;
    align-items: center;
    text-align: center;
    color: white;
    background:
        linear-gradient(rgba(35, 53, 32, .76), rgba(35, 53, 32, .76)),
        url('https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1600&q=85');
    background-position: center;
    background-size: cover;
}

.vehicles-hero h1 {
    font-size: clamp(35px, 5vw, 52px);
    margin-bottom: 15px;
}

.vehicles-hero p {
    font-size: 17px;
    max-width: 650px;
    margin: auto;
    line-height: 1.7;
}

/* CONTAINER */

.vehicles-container {
    width: min(1150px, 92%);
    margin: auto;
}

.vehicles-section {
    padding: 65px 0;
}

.section-heading {
    text-align: center;
    margin-bottom: 38px;
}

.section-heading span {
    color: var(--primary);
    font-size: 13px;
    font-weight: bold;
    letter-spacing: 2px;
}

.section-heading h2 {
    font-size: 32px;
    margin: 12px 0;
}

.section-heading p {
    color: var(--muted);
    line-height: 1.7;
}

/* STATS */

.vehicle-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-top: -40px;
    position: relative;
}

.stat-card {
    background: white;
    padding: 24px 15px;
    border-radius: 13px;
    text-align: center;
    box-shadow: 0 6px 20px rgba(0,0,0,.08);
}

.stat-card .icon {
    font-size: 29px;
    margin-bottom: 10px;
}

.stat-card h3 {
    font-size: 27px;
    color: var(--primary);
    margin-bottom: 6px;
}

.stat-card p {
    color: var(--muted);
    font-size: 13px;
}

/* SEARCH AND FILTER */

.vehicle-controls {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 30px;
}

.vehicle-search {
    flex: 1;
    min-width: 230px;
}

.vehicle-search input {
    width: 100%;
    padding: 14px 17px;
    border: 1px solid #dce2d4;
    border-radius: 9px;
    outline: none;
    font-size: 14px;
}

.vehicle-search input:focus {
    border-color: var(--primary);
}

.vehicle-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.filter-btn {
    border: 1px solid var(--primary);
    color: var(--primary);
    background: transparent;
    padding: 11px 16px;
    border-radius: 25px;
    cursor: pointer;
    font-weight: bold;
    font-size: 13px;
    transition: .3s;
}

.filter-btn.active,
.filter-btn:hover {
    background: var(--primary);
    color: white;
}

/* VEHICLE GRID */

.vehicles-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 25px;
}

.vehicle-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 7px 22px rgba(0,0,0,.07);
    transition: .3s;
}

.vehicle-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 28px rgba(0,0,0,.12);
}

.vehicle-image {
    height: 205px;
    position: relative;
    overflow: hidden;
    background: #e7ecdf;
}

.vehicle-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: .4s;
}

.vehicle-card:hover .vehicle-image img {
    transform: scale(1.06);
}

.vehicle-status {
    position: absolute;
    top: 15px;
    right: 15px;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    background: #e4f5e5;
    color: #26743b;
}

.vehicle-status.on-trip {
    background: #fff0d6;
    color: #99600c;
}

.vehicle-status.maintenance {
    background: #ffe1e1;
    color: #b83232;
}

.vehicle-content {
    padding: 22px;
}

.vehicle-id {
    color: var(--primary);
    font-size: 12px;
    font-weight: bold;
    letter-spacing: 1px;
}

.vehicle-content h3 {
    font-size: 20px;
    margin: 9px 0;
}

.vehicle-number {
    color: var(--muted);
    font-size: 14px;
    margin-bottom: 18px;
}

.vehicle-details {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    border-top: 1px solid #edf0e8;
    border-bottom: 1px solid #edf0e8;
    padding: 17px 0;
}

.vehicle-detail {
    font-size: 12px;
    color: var(--muted);
}

.vehicle-detail strong {
    display: block;
    color: var(--dark);
    font-size: 14px;
    margin-top: 6px;
}

.vehicle-route {
    padding: 15px 0;
    font-size: 13px;
    color: var(--muted);
}

.vehicle-route strong {
    color: var(--dark);
}

.vehicle-footer {
    display: flex;
    gap: 10px;
    padding: 0 22px 22px;
}

.vehicle-btn {
    width: 100%;
    text-align: center;
    text-decoration: none;
    padding: 12px 8px;
    border-radius: 8px;
    background: var(--accent);
    color: var(--dark);
    font-size: 13px;
    font-weight: bold;
    transition: .3s;
}

.vehicle-btn:hover {
    background: var(--secondary);
    color: white;
}

/* EMPTY STATE */

.no-vehicles {
    display: none;
    grid-column: 1 / -1;
    text-align: center;
    padding: 45px 20px;
    background: white;
    border-radius: 12px;
}

.no-vehicles h3 {
    margin-bottom: 10px;
}

/* INFORMATION */

.vehicle-info-section {
    background: #edf1df;
}

.vehicle-info-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 22px;
}

.vehicle-info-card {
    background: white;
    padding: 28px 22px;
    border-radius: 13px;
    text-align: center;
}

.vehicle-info-card .info-icon {
    font-size: 35px;
    margin-bottom: 13px;
}

.vehicle-info-card h3 {
    margin-bottom: 10px;
}

.vehicle-info-card p {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
}

/* CTA */

.vehicle-cta {
    background: var(--primary);
    color: white;
    text-align: center;
    padding: 60px 20px;
}

.vehicle-cta h2 {
    font-size: 30px;
    margin-bottom: 14px;
}

.vehicle-cta p {
    margin-bottom: 25px;
    line-height: 1.7;
}

.vehicle-cta a {
    display: inline-block;
    background: var(--accent);
    color: var(--dark);
    padding: 13px 28px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
}

/* RESPONSIVE */

@media(max-width: 950px) {
    .vehicles-grid {
        grid-template-columns: repeat(2, 1fr);
    }

    .vehicle-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 650px) {
    .vehicles-grid,
    .vehicle-info-grid {
        grid-template-columns: 1fr;
    }

    .vehicle-controls {
        align-items: stretch;
    }

    .vehicle-search {
        width: 100%;
    }

    .vehicle-filters {
        justify-content: center;
    }

    .section-heading h2 {
        font-size: 26px;
    }

    .vehicles-section {
        padding: 50px 0;
    }
}
</style>

<div class="vehicles-page">

    <!-- HERO SECTION -->
    <section class="vehicles-hero">
        <div>
            <h1>Our Campus Vehicles</h1>
            <p>
                Discover the vehicles that support campus transportation.
                Explore vehicle details, seating capacity and availability.
            </p>
        </div>
    </section>

    <!-- VEHICLE STATISTICS -->
    <div class="vehicles-container">
        <div class="vehicle-stats">

            <div class="stat-card">
                <div class="icon">🚌</div>
                <h3><?= $totalVehicles ?></h3>
                <p>Total Vehicles</p>
            </div>

            <div class="stat-card">
                <div class="icon">✅</div>
                <h3><?= $availableVehicles ?></h3>
                <p>Available Vehicles</p>
            </div>

            <div class="stat-card">
                <div class="icon">🚍</div>
                <h3><?= $onTripVehicles ?></h3>
                <p>Currently On Trip</p>
            </div>

            <div class="stat-card">
                <div class="icon">🔧</div>
                <h3><?= $maintenanceVehicles ?></h3>
                <p>Under Maintenance</p>
            </div>

        </div>
    </div>

    <!-- VEHICLES SECTION -->
    <section class="vehicles-section">
        <div class="vehicles-container">

            <div class="section-heading">
                <span>OUR FLEET</span>
                <h2>Explore Our Vehicles</h2>
                <p>
                    Find vehicle information and check the displayed
                    availability status.
                </p>
            </div>

            <!-- SEARCH AND FILTER -->
            <div class="vehicle-controls">

                <div class="vehicle-search">
                    <input
                        type="text"
                        id="vehicleSearch"
                        placeholder="Search by vehicle name, number or route..."
                        aria-label="Search vehicles">
                </div>

                <div class="vehicle-filters">
                    <button class="filter-btn active" data-filter="all">
                        All Vehicles
                    </button>

                    <button class="filter-btn" data-filter="bus">
                        Buses
                    </button>

                    <button class="filter-btn" data-filter="van">
                        Vans
                    </button>

                    <button class="filter-btn" data-filter="available">
                        Available
                    </button>
                </div>

            </div>

            <!-- VEHICLE CARDS -->
            <div class="vehicles-grid" id="vehiclesGrid">

                <?php if ($databaseError !== ""): ?>
                    <p><?= htmlspecialchars($databaseError) ?></p>
                <?php elseif (!$vehicles): ?>
                    <p>No records available.</p>
                <?php else: ?>
                <?php foreach ($vehicles as $vehicle): ?>

                    <?php
                    $statusClass = '';

                    if ($vehicle['status'] === 'inactive') {
                        $statusClass = 'on-trip';
                    } elseif ($vehicle['status'] === 'maintenance') {
                        $statusClass = 'maintenance';
                    }
                    ?>

                    <article class="vehicle-card"
                        data-type="<?= htmlspecialchars(strtolower($vehicle['vehicle_type'] ?? '')) ?>"
                        data-status="<?= htmlspecialchars(strtolower($vehicle['status'])) ?>"
                        data-search="<?= htmlspecialchars(strtolower(
                            $vehicle['id'] . ' ' .
                            $vehicle['vehicle_name'] . ' ' .
                            $vehicle['vehicle_number'] . ' ' .
                            ($vehicle['route_name'] ?: '') . ' ' .
                            ($vehicle['driver_name'] ?: '')
                        )) ?>">

                        <div class="vehicle-image">
                            <?php if (!empty($vehicle['image'])): ?>
                                <img
                                    src="<?= htmlspecialchars($vehicle['image']) ?>"
                                    alt="<?= htmlspecialchars($vehicle['vehicle_name']) ?>"
                                    loading="lazy">
                            <?php else: ?>
                                <div style="min-height:220px;display:flex;align-items:center;justify-content:center;color:#687361;">
                                    Image unavailable
                                </div>
                            <?php endif; ?>

                            <span class="vehicle-status <?= $statusClass ?>">
                                <?= htmlspecialchars(ucfirst($vehicle['status'])) ?>
                            </span>

                        </div>

                        <div class="vehicle-content">

                            <span class="vehicle-id">
                                <?= htmlspecialchars((string)$vehicle['id']) ?>
                            </span>

                            <h3><?= htmlspecialchars($vehicle['vehicle_name']) ?></h3>

                            <div class="vehicle-number">
                                🚘 <?= htmlspecialchars($vehicle['vehicle_number']) ?>
                            </div>

                            <div class="vehicle-details">

                                <div class="vehicle-detail">
                                    Vehicle Type
                                    <strong><?= htmlspecialchars(ucfirst($vehicle['vehicle_type'] ?? 'Not available')) ?></strong>
                                </div>

                                <div class="vehicle-detail">
                                    Registration
                                    <strong><?= htmlspecialchars($vehicle['registration_number']) ?></strong>
                                </div>

                                <div class="vehicle-detail">
                                    Seating Capacity
                                    <strong><?= (int)$vehicle['capacity'] ?> Seats</strong>
                                </div>

                                <div class="vehicle-detail">
                                    Capacity
                                    <strong><?= (int)$vehicle['capacity'] ?> Seats</strong>
                                </div>

                            </div>

                            <div class="vehicle-route">
                                👨‍✈️ Driver:
                                <strong><?= htmlspecialchars($vehicle['driver_name'] ?: 'Not Assigned') ?></strong>
                                <br><br>
                                📍 Route:
                                <strong><?= htmlspecialchars($vehicle['route_name'] ?: 'Not Assigned') ?></strong>
                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>
                <?php endif; ?>

                <div class="no-vehicles" id="noVehicles">
                    <h3>No Vehicles Found</h3>
                    <p>Try searching with a different vehicle name or number.</p>
                </div>

            </div>

        </div>
    </section>

    <!-- VEHICLE INFORMATION -->
    <section class="vehicles-section vehicle-info-section">
        <div class="vehicles-container">

            <div class="section-heading">
                <span>TRAVEL WITH CONFIDENCE</span>
                <h2>Our Transportation Standards</h2>
                <p>
                    Important aspects of a well-managed campus fleet.
                </p>
            </div>

            <div class="vehicle-info-grid">

                <div class="vehicle-info-card">
                    <div class="info-icon">🛡️</div>
                    <h3>Safety First</h3>
                    <p>
                        Vehicle safety and regular inspections
                        should be prioritized.
                    </p>
                </div>

                <div class="vehicle-info-card">
                    <div class="info-icon">🔧</div>
                    <h3>Vehicle Maintenance</h3>
                    <p>
                        Proper maintenance helps support reliable
                        transportation services.
                    </p>
                </div>

                <div class="vehicle-info-card">
                    <div class="info-icon">👨‍✈️</div>
                    <h3>Driver Information</h3>
                    <p>
                        Access relevant driver information
                        through the transportation system.
                    </p>
                </div>

            </div>

        </div>
    </section>

    <!-- CTA -->
    <section class="vehicle-cta">
        <h2>Find Your Campus Ride</h2>
        <p>
            Explore the available routes and plan your next
            campus transportation journey.
        </p>

        <a href="routes.php">Explore Routes →</a>
    </section>

</div>

<script>
const vehicleSearch = document.getElementById("vehicleSearch");
const vehicleCards = document.querySelectorAll(".vehicle-card");
const vehicleFilterButtons = document.querySelectorAll(".filter-btn");
const noVehicles = document.getElementById("noVehicles");

let selectedVehicleFilter = "all";

function filterVehicles() {

    const searchText = vehicleSearch.value.toLowerCase().trim();
    let visibleVehicles = 0;

    vehicleCards.forEach(card => {

        const searchData = card.dataset.search || "";
        const type = card.dataset.type || "";
        const status = card.dataset.status || "";

        const matchesSearch = searchData.includes(searchText);

        let matchesFilter = false;

        if (selectedVehicleFilter === "all") {
            matchesFilter = true;
        } else if (selectedVehicleFilter === "bus") {
            matchesFilter = type === "bus";
        } else if (selectedVehicleFilter === "van") {
            matchesFilter = type === "van";
        } else if (selectedVehicleFilter === "available") {
            matchesFilter = status === "available";
        }

        if (matchesSearch && matchesFilter) {
            card.style.display = "";
            visibleVehicles++;
        } else {
            card.style.display = "none";
        }

    });

    noVehicles.style.display =
        visibleVehicles === 0 ? "block" : "none";
}

vehicleSearch.addEventListener("input", filterVehicles);

vehicleFilterButtons.forEach(button => {

    button.addEventListener("click", () => {

        vehicleFilterButtons.forEach(btn => {
            btn.classList.remove("active");
        });

        button.classList.add("active");

        selectedVehicleFilter = button.dataset.filter;

        filterVehicles();
    });

});
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
