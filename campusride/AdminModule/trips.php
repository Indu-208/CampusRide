<?php
date_default_timezone_set('Asia/Kolkata');

$pageTitle = 'Trip Management';
$trips = [];
$tripVehicles = [];
$tripDrivers = [];
$tripRoutes = [];
$tripStats = ['today' => 0, 'ongoing' => 0, 'scheduled' => 0, 'completed' => 0];
$tripError = '';
$tripActionMessage = '';
$tripActionType = '';
if (isset($_GET['saved'])) {
    $tripActionMessage = $_GET['saved'] === 'updated'
        ? 'Trip status updated successfully.'
        : 'Trip dispatched successfully.';
    $tripActionType = 'success';
} elseif (isset($_GET['error'])) {
    $tripActionMessages = [
        'driver_account_unavailable' => 'The selected driver has no linked login account and cannot receive trip updates.',
        'driver_unavailable' => 'The selected driver is not currently available.',
        'vehicle_unavailable' => 'The selected vehicle is unavailable or does not have enough capacity.',
        'route_unavailable' => 'The selected route is not available.',
        'schedule_conflict' => 'The selected driver or vehicle already has a conflicting trip.',
        'invalid_transition' => 'That trip status change is not allowed.',
        'not_found' => 'The selected trip could not be found.',
        'invalid' => 'The trip details are invalid.',
        'save' => 'The trip could not be saved. Please try again.'
    ];
    $errorCode = is_string($_GET['error']) ? $_GET['error'] : '';
    $tripActionMessage = $tripActionMessages[$errorCode] ?? 'The trip operation could not be completed.';
    $tripActionType = 'error';
}
try {
    require_once __DIR__ . '/../config/database.php';
    $trips = $pdo->query(
        "SELECT t.*, r.route_name, r.route_code, v.vehicle_name, v.vehicle_number,
                u.full_name AS driver_name
         FROM trips t
         LEFT JOIN routes r ON r.id=t.route_id
         LEFT JOIN vehicles v ON v.id=t.vehicle_id
         LEFT JOIN drivers d ON d.id=t.driver_id
         LEFT JOIN campusride_users u ON u.id=d.user_id
         ORDER BY t.trip_date DESC, t.start_time DESC"
    )->fetchAll();
    $today = date('Y-m-d');
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM trips WHERE trip_date=?");
    $countStmt->execute([$today]);
    $tripStats['today'] = (int)$countStmt->fetchColumn();
    foreach (['ongoing', 'completed'] as $status) {
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM trips WHERE trip_date=? AND trip_status=?");
        $countStmt->execute([$today, $status]);
        $tripStats[$status] = (int)$countStmt->fetchColumn();
    }
    $tripStats['scheduled'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM trips WHERE trip_status='scheduled' AND trip_date>=CURRENT_DATE()"
    )->fetchColumn();
    $tripVehicles = $pdo->query(
        "SELECT v.id, v.vehicle_name, v.vehicle_number, v.capacity
         FROM vehicles v
         WHERE v.status='active'
           AND NOT EXISTS (SELECT 1 FROM trips t WHERE t.vehicle_id=v.id AND t.trip_status='ongoing')
         ORDER BY v.vehicle_name"
    )->fetchAll();
    $tripDrivers = $pdo->query(
        "SELECT d.id, u.full_name
         FROM drivers d JOIN campusride_users u ON u.id=d.user_id
         WHERE d.availability='available' ORDER BY u.full_name"
    )->fetchAll();
    $tripRoutes = $pdo->query(
        "SELECT id, route_code, route_name FROM routes WHERE status='active' ORDER BY route_name"
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $tripError = 'Trip information is temporarily unavailable.';
}
include __DIR__ . '/adminincludes/adminheader.php'; 
include __DIR__ . '/adminincludes/adminsidebar.php'; 
?>

<style>
  :root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --light-bg: #FBF9CA;
    --white: #ffffff;
    --text-dark: #263326;
    --text-light: #5c6b58;
    --border: #dce3d1;
  }

  * {
    box-sizing: border-box;
  }

  body {
    margin: 0;
    font-family: 'Inter', sans-serif;
    background: linear-gradient(180deg, rgba(251, 249, 202, 0.35) 0%, #f7f9f2 100%);
    color: var(--text-dark);
  }

  .main-content {
    margin-left: 260px;
    padding: 105px 30px 30px;
    min-height: 100vh;
    width: calc(100% - 260px);
  }

  /* Page Header */
  .page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
    width: 100%;
  }

  .page-header h2 {
    font-family: 'Poppins', sans-serif;
    font-size: 25px;
    margin: 0 0 6px;
    color: var(--text-dark);
  }

  .page-header p {
    color: var(--text-light);
    margin: 0;
    font-size: 14px;
  }

  .trip-feedback {
    margin-bottom: 20px;
    padding: 12px 15px;
    border: 1px solid var(--border);
    border-radius: 9px;
    font-size: 13px;
  }

  .trip-feedback.success {
    color: #355a37;
    background: #e8f3e5;
    border-color: #b7d1ad;
  }

  .trip-feedback.error {
    color: #8b2f2f;
    background: #fff0ef;
    border-color: #e7b5b1;
  }

  .btn-primary {
    background: var(--primary);
    color: var(--white);
    border: none;
    padding: 12px 20px;
    border-radius: 10px;
    font-family: 'Inter', sans-serif;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: 0.25s;
  }

  .btn-primary:hover {
    background: #687d56;
    transform: translateY(-2px);
    box-shadow: 0 6px 15px rgba(123, 146, 104, 0.25);
  }

  /* Stats Grid */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 25px;
    width: 100%;
  }

  .stat-card {
    background: var(--white);
    padding: 20px;
    border-radius: 13px;
    border: 1px solid var(--border);
    border-top: 4px solid var(--secondary);
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: 0.3s;
  }

  .stat-card:hover {
    transform: translateY(-3px);
    border-top-color: var(--primary);
    box-shadow: 0 8px 20px rgba(123, 146, 104, 0.14);
  }

  .stat-info p {
    color: var(--text-light);
    font-size: 13px;
    margin: 0 0 8px;
  }

  .stat-info h3 {
    font-size: 26px;
    margin: 0;
    font-family: 'Poppins', sans-serif;
  }

  .stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: var(--light-bg);
    border: 1px solid var(--accent);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
  }

  /* Content Card & Filter Bar */
  .content-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px;
    width: 100%;
  }

  .filter-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 20px;
    width: 100%;
  }

  .search-box {
    position: relative;
    flex: 1;
    min-width: 240px;
    max-width: 400px;
  }

  .search-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-light);
    font-size: 14px;
  }

  .search-box input {
    width: 100%;
    padding: 10px 14px 10px 38px;
    border: 1px solid var(--border);
    border-radius: 9px;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    outline: none;
    transition: 0.2s;
  }

  .search-box input:focus {
    border-color: var(--primary);
    background: rgba(251, 249, 202, 0.2);
  }

  .filter-select {
    padding: 10px 14px;
    border: 1px solid var(--border);
    border-radius: 9px;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    color: var(--text-dark);
    background: var(--white);
    outline: none;
    cursor: pointer;
  }

  .filter-select:focus {
    border-color: var(--primary);
  }

  /* Trips Table - Full Width */
  .table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 8px;
    border: 1px solid var(--border);
  }

  .trip-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
  }

  .trip-table th {
    background: var(--light-bg);
    color: var(--text-dark);
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    padding: 14px 16px;
    border-bottom: 2px solid var(--secondary);
    white-space: nowrap;
  }

  .trip-table td {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
    vertical-align: middle;
  }

  .trip-table th:last-child,
  .trip-table td:last-child {
    text-align: right;
  }

  .trip-table tbody tr:hover {
    background: rgba(242, 240, 152, 0.2);
  }

  .trip-table tbody tr:last-child td {
    border-bottom: none;
  }

  .empty-row {
    height: 150px;
    text-align: center !important;
    color: var(--text-light);
    font-size: 13px;
  }

  /* Modal */
  .modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(38, 51, 38, 0.45);
    z-index: 1000;
    justify-content: center;
    align-items: center;
    padding: 20px;
  }

  .modal-overlay.active {
    display: flex;
  }

  .modal-box {
    background: var(--white);
    border-radius: 14px;
    width: 100%;
    max-width: 520px;
    border: 1px solid var(--border);
    overflow: hidden;
    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
  }

  .modal-header {
    background: var(--light-bg);
    padding: 18px 22px;
    border-bottom: 1px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .modal-header h3 {
    margin: 0;
    font-family: 'Poppins', sans-serif;
    font-size: 17px;
  }

  .close-modal {
    background: none;
    border: none;
    font-size: 20px;
    color: var(--text-light);
    cursor: pointer;
  }

  .modal-body {
    padding: 22px;
    display: grid;
    gap: 14px;
  }

  .form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 6px;
  }

  .form-group input,
  .form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    outline: none;
  }

  .form-group input:focus,
  .form-group select:focus {
    border-color: var(--primary);
  }

  .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
  }

  .modal-footer {
    padding: 15px 22px;
    border-top: 1px solid var(--border);
    display: flex;
    justify-content: flex-end;
    gap: 10px;
  }

  .btn-secondary {
    background: var(--white);
    border: 1px solid var(--border);
    padding: 10px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
  }

  @media (max-width: 1100px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
  }

  @media (max-width: 768px) {
    .main-content {
      margin-left: 0;
      width: 100%;
      padding: 95px 18px 25px;
    }
  }

  @media (max-width: 480px) {
    .stats-grid { grid-template-columns: 1fr; }
    .form-row { grid-template-columns: 1fr; }
  }
</style>

<main class="main-content">
  <!-- Header -->
  <section class="page-header">
    <div>
      <h2>Trip Management</h2>
      <p>Dispatch scheduled rides, monitor active campus trips, and record trip completions.</p>
    </div>
    <button class="btn-primary" onclick="toggleModal(true)">
      <i class="fa-solid fa-plus"></i> Dispatch New Trip
    </button>
  </section>
  <?php if ($tripActionMessage !== ''): ?>
    <div class="trip-feedback <?= htmlspecialchars($tripActionType) ?>" role="<?= $tripActionType === 'error' ? 'alert' : 'status' ?>">
      <?= htmlspecialchars($tripActionMessage) ?>
    </div>
  <?php endif; ?>

  <!-- Trip Stats -->
  <section class="stats-grid">
    <div class="stat-card">
      <div class="stat-info">
        <p>Total Trips Today</p>
        <h3><?= (int)$tripStats['today'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-route"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Ongoing Trips</p>
        <h3 id="ongoingCount"><?= (int)$tripStats['ongoing'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-bus"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Scheduled Next</p>
        <h3><?= (int)$tripStats['scheduled'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-clock"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Completed Today</p>
        <h3 id="completedCount"><?= (int)$tripStats['completed'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-circle-check"></i>
      </div>
    </div>
  </section>

  <!-- Trips Directory -->
  <section class="content-card">
    <div class="filter-bar">
      <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="tripSearch" placeholder="Search by Trip ID, vehicle, driver, or route..." onkeyup="filterTrips()">
      </div>

      <select id="statusFilter" class="filter-select" onchange="filterTrips()">
        <option value="all">All Trip Statuses</option>
        <option value="ongoing">Ongoing</option>
        <option value="scheduled">Scheduled</option>
        <option value="completed">Completed</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </div>

    <div class="table-wrapper">
      <table class="trip-table" id="tripTable">
        <thead>
          <tr>
            <th>Trip ID</th>
            <th>Route / Destination</th>
            <th>Vehicle &amp; Driver</th>
            <th>Departure &amp; ETA</th>
            <th>Passengers</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($tripError !== ''): ?>
            <tr><td colspan="7" class="empty-row"><?= htmlspecialchars($tripError) ?></td></tr>
          <?php elseif (!$trips): ?>
            <tr><td colspan="7" class="empty-row">No trips dispatched yet. Click <strong>"Dispatch New Trip"</strong> to schedule one.</td></tr>
          <?php else: ?>
            <?php foreach ($trips as $trip): ?>
              <tr data-status="<?= htmlspecialchars($trip['trip_status']) ?>">
                <td><?= (int)$trip['id'] ?></td>
                <td><?= htmlspecialchars($trip['route_code'] . ' - ' . $trip['route_name']) ?></td>
                <td><?= htmlspecialchars(($trip['vehicle_name'] ?: 'Vehicle unavailable') . ' / ' . ($trip['driver_name'] ?: 'Driver unavailable')) ?></td>
                <td><?= htmlspecialchars($trip['start_time'] ?: $trip['trip_date']) ?><?= $trip['end_time'] ? ' – ' . htmlspecialchars($trip['end_time']) : '' ?></td>
                <td><?= (int)$trip['passenger_count'] ?></td>
                <td><?= htmlspecialchars(ucfirst($trip['trip_status'])) ?></td>
                <td>
                  <?php if (in_array($trip['trip_status'], ['scheduled', 'ongoing'], true)): ?>
                    <form action="process_trip.php" method="POST" style="display:flex;gap:6px;align-items:center">
                      <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="action" value="update">
                      <input type="hidden" name="trip_id" value="<?= (int)$trip['id'] ?>">
                      <select name="trip_status" aria-label="Trip status">
                        <?php if ($trip['trip_status'] === 'scheduled'): ?>
                          <option value="ongoing">Start</option>
                          <option value="cancelled">Cancel</option>
                        <?php else: ?>
                          <option value="completed">Complete</option>
                          <option value="cancelled">Cancel</option>
                        <?php endif; ?>
                      </select>
                      <button type="submit" class="btn-secondary">Save</button>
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

<!-- Dispatch New Trip Modal -->
<div class="modal-overlay" id="tripModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3>Dispatch New Trip</h3>
      <button class="close-modal" onclick="toggleModal(false)">&times;</button>
    </div>

    <form action="process_trip.php" method="POST">
      <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label for="route_name">Route or Destination</label>
          <select id="route_name" name="route_id" required>
            <option value="">-- Choose Route --</option>
            <?php foreach ($tripRoutes as $route): ?>
              <option value="<?= (int)$route['id'] ?>"><?= htmlspecialchars($route['route_code'] . ' - ' . $route['route_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="vehicle_id">Select Vehicle</label>
            <select id="vehicle_id" name="vehicle_id" required>
              <option value="">-- Choose Vehicle --</option>
              <?php foreach ($tripVehicles as $vehicle): ?>
                <option value="<?= (int)$vehicle['id'] ?>"><?= htmlspecialchars($vehicle['vehicle_name'] . ' (' . $vehicle['vehicle_number'] . ') - ' . $vehicle['capacity'] . ' seats') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="driver_id">Assign Driver</label>
            <select id="driver_id" name="driver_id" required>
              <option value="">-- Choose Driver --</option>
              <?php foreach ($tripDrivers as $driver): ?>
                <option value="<?= (int)$driver['id'] ?>"><?= htmlspecialchars($driver['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="departure_time">Departure Time</label>
            <input type="time" id="departure_time" name="departure_time" required>
          </div>

          <div class="form-group">
            <label for="passenger_count">Passenger Count</label>
            <input type="number" id="passenger_count" name="passenger_count" min="1" max="60" placeholder="Enter count" required>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="toggleModal(false)">Cancel</button>
        <button type="submit" name="dispatch_trip" class="btn-primary">Dispatch Trip</button>
      </div>
    </form>
  </div>
</div>

<script>
  function toggleModal(show) {
    const modal = document.getElementById('tripModal');
    modal.classList.toggle('active', show);
  }

  function filterTrips() {
    const searchVal = document.getElementById('tripSearch').value.toLowerCase();
    const statusVal = document.getElementById('statusFilter').value.toLowerCase();
    const rows = document.querySelectorAll('#tripTable tbody tr');

    rows.forEach(row => {
      if (row.querySelector('.empty-row')) return;
      const text = row.innerText.toLowerCase();
      const matchesSearch = text.includes(searchVal);
      const matchesStatus = statusVal === 'all' || row.dataset.status === statusVal;

      row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
    });
  }

  window.addEventListener('click', function(e) {
    const modal = document.getElementById('tripModal');
    if (e.target === modal) {
      toggleModal(false);
    }
  });
</script>