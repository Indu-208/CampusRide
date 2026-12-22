<?php
$pageTitle = "Vehicle Management";
$vehicles = [];
$routes = [];
$drivers = [];
$vehicleStats = ['total'=>0,'active'=>0,'trip'=>0,'maintenance'=>0];
$databaseError = '';
try {
    require_once __DIR__ . '/../config/database.php';
    $vehicles = $pdo->query(
        "SELECT v.*, r.route_name, r.status AS route_status,
                u.full_name AS driver_name,
                EXISTS(SELECT 1 FROM trips t WHERE t.vehicle_id=v.id AND t.trip_status='ongoing') AS is_on_trip
         FROM vehicles v
         LEFT JOIN routes r ON r.id = v.route_id
         LEFT JOIN drivers d ON d.id = v.driver_id
         LEFT JOIN campusride_users u ON u.id = d.user_id
         ORDER BY v.id ASC"
    )->fetchAll();
    $routes = $pdo->query("SELECT id, route_code, route_name FROM routes ORDER BY route_name")->fetchAll();
    $drivers = $pdo->query(
        "SELECT d.id, u.full_name
         FROM drivers d
         JOIN campusride_users u ON u.id=d.user_id
         ORDER BY u.full_name"
    )->fetchAll();
    $vehicleStats['total'] = (int)$pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
    $vehicleStats['active'] = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status='active'")->fetchColumn();
    $vehicleStats['trip'] = (int)$pdo->query("SELECT COUNT(DISTINCT vehicle_id) FROM trips WHERE trip_status='ongoing'")->fetchColumn();
    $vehicleStats['maintenance'] = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status='maintenance'")->fetchColumn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $databaseError = 'Vehicle information is temporarily unavailable.';
}
include __DIR__ . '/adminincludes/adminheader.php'; 
include __DIR__ . '/adminincludes/adminsidebar.php'; 
?>

<style>
/* VEHICLE MANAGEMENT PAGE */

.main-content {
    margin-left: 260px;
    padding: 105px 30px 35px;
    min-height: 100vh;
    background: #f7f8f3;
}

.page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.page-heading h2 {
    font-family: 'Poppins', sans-serif;
    font-size: 24px;
    margin: 0 0 6px;
    color: #263326;
}

.page-heading p {
    font-size: 13px;
    color: #777;
    margin: 0;
}

.add-vehicle-btn {
    background: #7B9268;
    color: white;
    padding: 12px 18px;
    border: none;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 9px;
    transition: 0.3s;
}

.add-vehicle-btn:hover {
    background: #657b55;
}

/* OVERVIEW CARDS */

.vehicle-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.vehicle-stat-card {
    background: #fff;
    border: 1px solid #e8eadf;
    border-radius: 12px;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.vehicle-stat-card p {
    color: #777;
    font-size: 13px;
    margin: 0 0 10px;
}

.vehicle-stat-card h3 {
    font-family: 'Poppins', sans-serif;
    font-size: 25px;
    margin: 0;
}

.vehicle-stat-icon {
    height: 45px;
    width: 45px;
    border-radius: 10px;
    background: #FBF9CA;
    color: #7B9268;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
}

/* FILTER SECTION */

.vehicle-toolbar {
    background: #fff;
    border: 1px solid #e8eadf;
    border-radius: 12px;
    padding: 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
}

.search-box {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #f7f8f3;
    padding: 11px 14px;
    border-radius: 8px;
    width: 280px;
}

.search-box i {
    color: #7B9268;
}

.search-box input {
    width: 100%;
    border: none;
    outline: none;
    background: transparent;
    font-size: 13px;
}

.filter-group {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.filter-group select {
    padding: 11px 13px;
    border: 1px solid #e8eadf;
    border-radius: 8px;
    outline: none;
    color: #555;
    background: #fff;
    font-size: 13px;
}

/* VEHICLE TABLE */

.vehicle-table-card {
    background: #fff;
    border: 1px solid #e8eadf;
    border-radius: 12px;
    padding: 20px;
}

.table-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
    gap: 10px;
}

.table-heading h3 {
    font-family: 'Poppins', sans-serif;
    font-size: 16px;
    margin: 0;
}

.table-heading span {
    font-size: 12px;
    color: #777;
}

.table-responsive {
    width: 100%;
    overflow-x: auto;
}

.vehicle-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

.vehicle-table th {
    background: #f5f7f0;
    color: #555;
    text-align: left;
    padding: 14px 12px;
    font-size: 12px;
    font-weight: 600;
}

.vehicle-table td {
    padding: 15px 12px;
    font-size: 13px;
    border-bottom: 1px solid #e8eadf;
}

.vehicle-table tbody tr:last-child td {
    border-bottom: none;
}

.empty-message {
    text-align: center;
    color: #888;
    padding: 45px 15px !important;
}

/* STATUS LABELS */

.status {
    display: inline-block;
    padding: 6px 11px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
}

.status.available {
    background: #eaf3e5;
    color: #557746;
}

.status.on-trip {
    background: #fff4d6;
    color: #9a761b;
}

.status.maintenance {
    background: #fde9e7;
    color: #bd5147;
}

/* ACTION BUTTONS */

.action-buttons {
    display: flex;
    gap: 8px;
}

.action-btn {
    width: 30px;
    height: 30px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    background: #f0f3eb;
    color: #7B9268;
}

.action-btn:hover {
    background: #FBF9CA;
}

/* ADD VEHICLE MODAL */

.modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 2000;
    align-items: center;
    justify-content: center;
    padding: 15px;
}

.modal.active {
    display: flex;
}

.modal-content {
    background: #fff;
    width: 100%;
    max-width: 650px;
    max-height: 90vh;
    overflow-y: auto;
    border-radius: 14px;
    padding: 25px;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
}

.modal-header h3 {
    font-family: 'Poppins', sans-serif;
    margin: 0;
    font-size: 19px;
}

.close-modal {
    background: none;
    border: none;
    font-size: 22px;
    cursor: pointer;
    color: #777;
}

.vehicle-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 17px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    font-size: 13px;
    font-weight: 600;
    color: #444;
}

.form-group input,
.form-group select {
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
    outline: none;
    font-family: inherit;
    font-size: 13px;
    width: 100%;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #7B9268;
}

.form-actions {
    grid-column: 1 / -1;
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 10px;
}

.cancel-btn,
.save-btn {
    padding: 11px 20px;
    border-radius: 7px;
    border: none;
    cursor: pointer;
    font-weight: 600;
}

.cancel-btn {
    background: #eee;
    color: #555;
}

.save-btn {
    background: #7B9268;
    color: white;
}

/* RESPONSIVE */

@media(max-width: 1100px) {
    .vehicle-stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 768px) {
    .main-content {
        margin-left: 0;
        padding: 95px 18px 25px;
    }

    .vehicle-toolbar {
        align-items: stretch;
    }

    .search-box {
        width: 100%;
    }

    .filter-group select {
        flex: 1;
    }
}

@media(max-width: 480px) {
    .vehicle-stats {
        grid-template-columns: 1fr;
    }

    .page-heading h2 {
        font-size: 20px;
    }

    .vehicle-form {
        grid-template-columns: 1fr;
    }

    .form-group.full-width,
    .form-actions {
        grid-column: 1;
    }

    .add-vehicle-btn {
        width: 100%;
        justify-content: center;
    }

    .modal-content {
        padding: 18px;
    }
}
</style>


<main class="main-content">

    <!-- PAGE HEADING -->

    <section class="page-heading">
        <div>
            <h2>Vehicle Management</h2>
            <p>Manage, monitor and maintain your campus transportation fleet.</p>
        </div>

        <button class="add-vehicle-btn" onclick="openVehicleModal()">
            <i class="fa-solid fa-plus"></i>
            Add New Vehicle
        </button>
    </section>


    <!-- VEHICLE STATISTICS -->

    <section class="vehicle-stats">

        <div class="vehicle-stat-card">
            <div>
                <p>Total Vehicles</p>
                <h3><?= (int)$vehicleStats['total'] ?></h3>
            </div>
            <div class="vehicle-stat-icon">
                <i class="fa-solid fa-bus"></i>
            </div>
        </div>

        <div class="vehicle-stat-card">
            <div>
                <p>Available Vehicles</p>
                <h3><?= (int)$vehicleStats['active'] ?></h3>
            </div>
            <div class="vehicle-stat-icon">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <div class="vehicle-stat-card">
            <div>
                <p>Vehicles On Trip</p>
                <h3><?= (int)$vehicleStats['trip'] ?></h3>
            </div>
            <div class="vehicle-stat-icon">
                <i class="fa-solid fa-route"></i>
            </div>
        </div>

        <div class="vehicle-stat-card">
            <div>
                <p>Under Maintenance</p>
                <h3><?= (int)$vehicleStats['maintenance'] ?></h3>
            </div>
            <div class="vehicle-stat-icon">
                <i class="fa-solid fa-screwdriver-wrench"></i>
            </div>
        </div>

    </section>


    <!-- SEARCH AND FILTER -->

    <section class="vehicle-toolbar">

        <div class="search-box">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" id="vehicleSearch"
                   placeholder="Search vehicle number or type...">
        </div>

        <div class="filter-group">

            <select id="statusFilter">
                <option value="">All Status</option>
                <option value="active">Available</option>
                <option value="on-trip">On Trip</option>
                <option value="inactive">Inactive</option>
                <option value="maintenance">Maintenance</option>
            </select>

            <select id="typeFilter">
                <option value="">All Vehicle Types</option>
                <option value="bus">Bus</option>
                <option value="van">Van</option>
                <option value="car">Car</option>
                <option value="other">Other</option>
            </select>

        </div>

    </section>


    <!-- VEHICLE TABLE -->

    <section class="vehicle-table-card">

        <div class="table-heading">
            <h3>Vehicle List</h3>
            <span>Vehicle records</span>
        </div>

        <div class="table-responsive">

            <table class="vehicle-table" id="vehicleTable">

                <thead>
                    <tr>
                        <th>Vehicle ID</th>
                        <th>Vehicle Number</th>
                        <th>Vehicle Type</th>
                        <th>Capacity</th>
                        <th>Assigned Driver</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($databaseError !== ''): ?>
                        <tr><td colspan="7" class="empty-message"><?= htmlspecialchars($databaseError) ?></td></tr>
                    <?php elseif (!$vehicles): ?>
                        <tr><td colspan="7" class="empty-message"><i class="fa-solid fa-bus" style="font-size:25px;color:#9CB687;"></i><p>No vehicle records available.</p></td></tr>
                    <?php else: ?>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <tr data-status="<?= $vehicle['is_on_trip'] ? 'on-trip' : htmlspecialchars($vehicle['status']) ?>"
                                data-type="<?= htmlspecialchars($vehicle['vehicle_type']) ?>">
                                <td><?= (int)$vehicle['id'] ?></td>
                                <td><?= htmlspecialchars($vehicle['vehicle_number']) ?></td>
                                <td><?= htmlspecialchars(ucfirst($vehicle['vehicle_type'] ?? 'other')) ?></td>
                                <td><?= (int)$vehicle['capacity'] ?></td>
                                <td><?= htmlspecialchars($vehicle['driver_name'] ?: 'Not assigned') ?></td>
                                <td><?= $vehicle['is_on_trip'] ? 'On Trip' : htmlspecialchars(ucfirst($vehicle['status'])) ?></td>
                                <td>
                                    <button type="button" class="cancel-btn"
                                            data-vehicle="<?= htmlspecialchars(json_encode($vehicle, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>"
                                            onclick="editVehicle(this)">Edit</button>
                                    <?php if ($vehicle['status'] === 'inactive'): ?>
                                        <form action="process_vehicle.php" method="POST" style="display:inline">
                                            <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <input type="hidden" name="vehicle_id" value="<?= (int)$vehicle['id'] ?>">
                                            <button type="submit" class="cancel-btn">Activate</button>
                                        </form>
                                    <?php else: ?>
                                        <form action="process_vehicle.php" method="POST" style="display:inline">
                                            <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="deactivate">
                                            <input type="hidden" name="vehicle_id" value="<?= (int)$vehicle['id'] ?>">
                                            <button type="submit" class="cancel-btn">Deactivate</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>

            </table>

        </div>

    </section>

</main>


<!-- ADD VEHICLE MODAL -->

<div class="modal" id="vehicleModal">

    <div class="modal-content">

        <div class="modal-header">
            <h3>Add New Vehicle</h3>

            <button class="close-modal" onclick="closeVehicleModal()">
                &times;
            </button>
        </div>

        <form class="vehicle-form" id="vehicleForm" action="process_vehicle.php" method="POST">
            <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="vehicle_id" id="vehicleId">
            <input type="hidden" name="action" id="vehicleAction" value="create">

            <div class="form-group">
                <label for="vehicleNumber">Vehicle Number</label>
                <input type="text" id="vehicleNumber" name="vehicle_number"
                       placeholder="Enter registration number" required>
            </div>

            <div class="form-group">
                <label for="vehicleName">Vehicle Name</label>
                <input type="text" id="vehicleName" name="vehicle_name"
                       placeholder="Enter vehicle name">
            </div>

            <div class="form-group">
                <label for="registrationNumber">Registration Number</label>
                <input type="text" id="registrationNumber" name="registration_number"
                       placeholder="Enter registration number" required>
            </div>

            <div class="form-group">
                <label for="vehicleType">Vehicle Type</label>
                <select id="vehicleType" name="vehicle_type" required>
                    <option value="">Select vehicle type</option>
                    <option value="bus">Bus</option>
                    <option value="van">Van</option>
                    <option value="car">Car</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label for="capacity">Passenger Capacity</label>
                <input type="number" id="capacity" name="capacity"
                       min="1" placeholder="Enter capacity" required>
            </div>

            <div class="form-group">
                <label for="driver">Assigned Driver</label>
                <select id="driver" name="driver_id">
                    <option value="">Unassigned</option>
                    <?php foreach ($drivers as $driver): ?>
                        <option value="<?= (int)$driver['id'] ?>"><?= htmlspecialchars($driver['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="vehicleRoute">Assigned Route</label>
                <select id="vehicleRoute" name="route_id">
                    <option value="">Unassigned</option>
                    <?php foreach ($routes as $route): ?>
                        <option value="<?= (int)$route['id'] ?>"><?= htmlspecialchars($route['route_code'] . ' - ' . $route['route_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="fuelType">Fuel Type</label>
                <select id="fuelType" name="fuel_type">
                    <option value="">Select fuel type</option>
                    <option value="Diesel">Diesel</option>
                    <option value="Petrol">Petrol</option>
                    <option value="Electric">Electric</option>
                    <option value="CNG">CNG</option>
                    <option value="Hybrid">Hybrid</option>
                </select>
            </div>

            <div class="form-group">
                <label for="vehicleStatus">Vehicle Status</label>
                <select id="vehicleStatus" name="vehicle_status" required>
                    <option value="">Select status</option>
                    <option value="active">Available</option>
                    <option value="inactive">Inactive</option>
                    <option value="maintenance">Maintenance</option>
                </select>
            </div>

            <div class="form-group full-width">
                <label for="vehicleModel">Vehicle Model</label>
                <input type="text" id="vehicleModel" name="model"
                       placeholder="Enter vehicle model">
            </div>

            <div class="form-actions">
                <button type="button" class="cancel-btn"
                        onclick="closeVehicleModal()">
                    Cancel
                </button>

                <button type="submit" class="save-btn">
                    Save Vehicle
                </button>
            </div>

        </form>

    </div>

</div>


<script>
// OPEN MODAL
function openVehicleModal() {
    const form = document.getElementById("vehicleForm");
    form.reset();
    document.querySelectorAll("#vehicleRoute option[data-current-route]").forEach(option => option.remove());
    document.getElementById("vehicleId").value = "";
    document.getElementById("vehicleAction").value = "create";
    document.querySelector("#vehicleModal .modal-header h3").textContent = "Add New Vehicle";
    document.getElementById("vehicleModal").classList.add("active");
}

function editVehicle(button) {
    const vehicle = JSON.parse(button.dataset.vehicle);
    document.getElementById("vehicleId").value = vehicle.id;
    document.getElementById("vehicleAction").value = "update";
    document.getElementById("vehicleNumber").value = vehicle.vehicle_number || "";
    document.getElementById("vehicleName").value = vehicle.vehicle_name || "";
    document.getElementById("registrationNumber").value = vehicle.registration_number || "";
    document.getElementById("vehicleType").value = vehicle.vehicle_type || "other";
    document.getElementById("capacity").value = vehicle.capacity || "";
    document.getElementById("driver").value = vehicle.driver_id || "";
    document.getElementById("vehicleRoute").value = vehicle.route_id || "";
    const routeSelect = document.getElementById("vehicleRoute");
    if (vehicle.route_id && !routeSelect.querySelector('option[value="' + vehicle.route_id + '"]')) {
        const assignedRoute = document.createElement("option");
        assignedRoute.value = vehicle.route_id;
        assignedRoute.dataset.currentRoute = "true";
        assignedRoute.textContent = (vehicle.route_name || "Assigned route") +
            (vehicle.route_status === "inactive" ? " (Inactive)" : "");
        routeSelect.appendChild(assignedRoute);
        routeSelect.value = vehicle.route_id;
    }
    document.getElementById("fuelType").value = vehicle.fuel_type || "";
    document.getElementById("vehicleStatus").value = vehicle.status || "active";
    document.getElementById("vehicleModel").value = vehicle.model || "";
    document.querySelector("#vehicleModal .modal-header h3").textContent = "Edit Vehicle";
    document.getElementById("vehicleModal").classList.add("active");
}

// CLOSE MODAL
function closeVehicleModal() {
    document.getElementById("vehicleModal").classList.remove("active");
}

// CLOSE MODAL WHEN CLICKING OUTSIDE
document.getElementById("vehicleModal").addEventListener("click", function(e) {
    if (e.target === this) {
        closeVehicleModal();
    }
});

// SEARCH AND FILTER UI
const searchInput = document.getElementById("vehicleSearch");
const statusFilter = document.getElementById("statusFilter");
const typeFilter = document.getElementById("typeFilter");

function filterVehicles() {
    const searchValue = searchInput.value.toLowerCase();
    const statusValue = statusFilter.value;
    const typeValue = typeFilter.value;

    document.querySelectorAll("#vehicleTable tbody tr").forEach(row => {
        if (row.cells.length < 7) return;

        const rowText = row.innerText.toLowerCase();
        const rowStatus = row.dataset.status || "";
        const rowType = row.dataset.type || "";

        const matchesSearch = rowText.includes(searchValue);
        const matchesStatus = !statusValue || rowStatus === statusValue;
        const matchesType = !typeValue || rowType === typeValue;

        row.style.display =
            matchesSearch && matchesStatus && matchesType ? "" : "none";
    });
}

searchInput.addEventListener("input", filterVehicles);
statusFilter.addEventListener("change", filterVehicles);
typeFilter.addEventListener("change", filterVehicles);

</script>