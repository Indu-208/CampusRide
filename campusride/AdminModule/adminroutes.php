<?php 
$pageTitle = 'Route Management'; 
$routes = [];
$routeVehicles = [];
$routeStats = ['routes'=>0,'active'=>0,'stops'=>0,'duration'=>0];
$databaseError = '';
try {
    require_once __DIR__ . '/../config/database.php';
    $routes = $pdo->query(
        "SELECT r.*, COALESCE(GROUP_CONCAT(rs.stop_name ORDER BY rs.stop_order SEPARATOR ' → '),'') AS stop_sequence,
                (SELECT COUNT(*) FROM vehicles v WHERE v.route_id = r.id) AS assigned_vehicle_count,
                (SELECT MIN(v.id) FROM vehicles v WHERE v.route_id = r.id) AS assigned_vehicle_id,
                (SELECT CONCAT(v.vehicle_name, ' (', v.vehicle_number, ')')
                 FROM vehicles v WHERE v.route_id=r.id ORDER BY v.id LIMIT 1) AS assigned_vehicle_label,
                (SELECT v.status FROM vehicles v WHERE v.route_id=r.id ORDER BY v.id LIMIT 1) AS assigned_vehicle_status
         FROM routes r
         LEFT JOIN route_stops rs ON rs.route_id = r.id
         GROUP BY r.id
         ORDER BY r.id ASC"
    )->fetchAll();
    $routeVehicles = $pdo->query(
        "SELECT id, vehicle_number, vehicle_name, status FROM vehicles ORDER BY vehicle_name"
    )->fetchAll();
    $routeStats['routes'] = (int)$pdo->query("SELECT COUNT(*) FROM routes")->fetchColumn();
    $routeStats['active'] = (int)$pdo->query("SELECT COUNT(*) FROM routes WHERE status='active'")->fetchColumn();
    $routeStats['stops'] = (int)$pdo->query("SELECT COUNT(*) FROM route_stops")->fetchColumn();
    $routeStats['duration'] = (int)$pdo->query("SELECT COALESCE(AVG(estimated_minutes),0) FROM routes")->fetchColumn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $databaseError = 'Route information is temporarily unavailable.';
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

  /* Route Table - Full Width */
  .table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 8px;
    border: 1px solid var(--border);
  }

  .route-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
  }

  .route-table th {
    background: var(--light-bg);
    color: var(--text-dark);
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    padding: 14px 16px;
    border-bottom: 2px solid var(--secondary);
    white-space: nowrap;
  }

  .route-table td {
    padding: 15px 16px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
    vertical-align: middle;
  }

  .route-table th:last-child,
  .route-table td:last-child {
    text-align: right;
  }

  .route-table tbody tr:hover {
    background: rgba(242, 240, 152, 0.2);
  }

  .route-table tbody tr:last-child td {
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
    max-width: 540px;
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
  .form-group select,
  .form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    outline: none;
  }

  .form-group input:focus,
  .form-group select:focus,
  .form-group textarea:focus {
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
      <h2>Route Management</h2>
      <p>Configure campus shuttle corridors, intermediate stops, and schedules.</p>
    </div>
    <button class="btn-primary" onclick="newRoute()">
      <i class="fa-solid fa-route"></i> Add New Route
    </button>
  </section>

  <!-- Route Stats -->
  <section class="stats-grid">
    <div class="stat-card">
      <div class="stat-info">
        <p>Total Routes</p>
        <h3><?= (int)$routeStats['routes'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-map-location-dot"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Active Corridors</p>
        <h3><?= (int)$routeStats['active'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-circle-check"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Total Campus Stops</p>
        <h3><?= (int)$routeStats['stops'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-location-dot"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Avg. Trip Duration</p>
        <h3><?= (int)$routeStats['duration'] ?> min</h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-stopwatch"></i>
      </div>
    </div>
  </section>

  <!-- Routes Directory -->
  <section class="content-card">
    <div class="filter-bar">
      <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="routeSearch" placeholder="Search by route code, name, or stop..." onkeyup="filterRoutes()">
      </div>

      <select id="statusFilter" class="filter-select" onchange="filterRoutes()">
        <option value="all">All Statuses</option>
        <option value="active">Active</option>
        <option value="inactive">Suspended</option>
      </select>
    </div>

    <div class="table-wrapper">
      <table class="route-table" id="routeTable">
        <thead>
          <tr>
            <th>Route Code</th>
            <th>Route Name</th>
            <th>Stops Sequence</th>
            <th>Distance &amp; Time</th>
            <th>Assigned Vehicle</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($databaseError !== ''): ?>
            <tr><td colspan="7" class="empty-row"><?= htmlspecialchars($databaseError) ?></td></tr>
          <?php elseif (!$routes): ?>
            <tr><td colspan="7" class="empty-row">No campus routes configured yet.</td></tr>
          <?php else: ?>
            <?php foreach ($routes as $route): ?>
              <tr data-status="<?= htmlspecialchars($route['status']) ?>">
                <td><?= htmlspecialchars($route['route_code']) ?></td>
                <td><?= htmlspecialchars($route['route_name']) ?></td>
                <td><?= htmlspecialchars($route['stop_sequence'] ?: 'No stops available') ?></td>
                <td><?= $route['distance_km'] !== null ? htmlspecialchars((string)$route['distance_km']) . ' km' : 'Not available' ?> / <?= $route['estimated_minutes'] !== null ? htmlspecialchars((string)$route['estimated_minutes']) . ' min' : 'Not available' ?></td>
                <td><?= (int)$route['assigned_vehicle_count'] ?> assigned</td>
                <td><?= htmlspecialchars(ucfirst($route['status'])) ?></td>
                <td>
                  <button type="button" class="btn-secondary"
                          data-route="<?= htmlspecialchars(json_encode($route, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>"
                          onclick="editRoute(this)">Edit</button>
                  <?php if ($route['status'] === 'active'): ?>
                    <form action="process_route.php" method="POST" style="display:inline">
                      <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="action" value="deactivate">
                      <input type="hidden" name="route_id" value="<?= (int)$route['id'] ?>">
                      <button type="submit" class="btn-secondary">Suspend</button>
                    </form>
                  <?php else: ?>
                    <form action="process_route.php" method="POST" style="display:inline">
                      <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="action" value="activate">
                      <input type="hidden" name="route_id" value="<?= (int)$route['id'] ?>">
                      <button type="submit" class="btn-secondary">Activate</button>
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

<!-- Create Route Modal -->
<div class="modal-overlay" id="routeModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3>Create New Route</h3>
      <button class="close-modal" onclick="toggleModal(false)">&times;</button>
    </div>

    <form action="process_route.php" method="POST" id="routeForm">
      <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="route_id" id="routeId">
      <input type="hidden" name="action" id="routeAction" value="create">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label for="route_code">Route Code</label>
            <input type="text" id="route_code" name="route_code" placeholder="Enter route code" required>
          </div>

          <div class="form-group">
            <label for="route_name">Route Name</label>
            <input type="text" id="route_name" name="route_name" placeholder="Enter route name" required>
          </div>
        </div>

        <div class="form-group">
          <label for="stops">Stops (Separate with commas in order)</label>
          <textarea id="stops" name="stops" rows="2" placeholder="Enter stops separated by commas" required></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="distance_km">Total Distance (km)</label>
            <input type="number" step="0.1" id="distance_km" name="distance_km" placeholder="Enter distance" required>
          </div>

          <div class="form-group">
            <label for="duration_mins">Estimated Duration (mins)</label>
            <input type="number" id="duration_mins" name="duration_mins" placeholder="Enter duration" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="assigned_vehicle">Assign Vehicle (Optional)</label>
            <select id="assigned_vehicle" name="assigned_vehicle">
              <option value="">-- Unassigned --</option>
              <?php foreach ($routeVehicles as $vehicle): ?>
                <?php if ($vehicle['status'] === 'active'): ?>
                  <option value="<?= (int)$vehicle['id'] ?>"><?= htmlspecialchars($vehicle['vehicle_name'] . ' (' . $vehicle['vehicle_number'] . ')') ?></option>
                <?php endif; ?>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="status">Route Status</label>
            <select id="status" name="status">
              <option value="active">Active</option>
              <option value="inactive">Suspended</option>
            </select>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="toggleModal(false)">Cancel</button>
        <button type="submit" name="add_route" class="btn-primary">Save Route</button>
      </div>
    </form>
  </div>
</div>

<script>
  function toggleModal(show) {
    const modal = document.getElementById('routeModal');
    modal.classList.toggle('active', show);
  }

  function newRoute() {
    document.getElementById('routeForm').reset();
    document.querySelectorAll('#assigned_vehicle option[data-current-vehicle]').forEach(option => option.remove());
    document.getElementById('routeId').value = '';
    document.getElementById('routeAction').value = 'create';
    document.querySelector('#routeModal h3').textContent = 'Create New Route';
    toggleModal(true);
  }

  function editRoute(button) {
    const route = JSON.parse(button.dataset.route);
    const stops = (route.stop_sequence || '').split(' → ').filter(Boolean).join(', ');
    document.getElementById('routeId').value = route.id;
    document.getElementById('routeAction').value = 'update';
    document.getElementById('route_code').value = route.route_code || '';
    document.getElementById('route_name').value = route.route_name || '';
    document.getElementById('stops').value = stops;
    document.getElementById('distance_km').value = route.distance_km || '';
    document.getElementById('duration_mins').value = route.estimated_minutes || '';
    const vehicleSelect = document.getElementById('assigned_vehicle');
    if (route.assigned_vehicle_id && !vehicleSelect.querySelector('option[value="' + route.assigned_vehicle_id + '"]')) {
      const option = document.createElement('option');
      option.value = route.assigned_vehicle_id;
      option.dataset.currentVehicle = 'true';
      option.textContent = (route.assigned_vehicle_label || 'Assigned vehicle') +
        (route.assigned_vehicle_status === 'inactive' ? ' (Inactive)' : '');
      vehicleSelect.appendChild(option);
    }
    vehicleSelect.value = route.assigned_vehicle_id || '';
    document.getElementById('status').value = route.status || 'active';
    document.querySelector('#routeModal h3').textContent = 'Edit Route';
    toggleModal(true);
  }

  function filterRoutes() {
    const searchVal = document.getElementById('routeSearch').value.toLowerCase();
    const statusVal = document.getElementById('statusFilter').value.toLowerCase();
    const rows = document.querySelectorAll('#routeTable tbody tr');

    rows.forEach(row => {
      if (row.querySelector('.empty-row')) return;
      const text = row.innerText.toLowerCase();
      const matchesSearch = text.includes(searchVal);
      const matchesStatus = statusVal === 'all' || row.dataset.status === statusVal;

      row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
    });
  }

  window.addEventListener('click', function(e) {
    const modal = document.getElementById('routeModal');
    if (e.target === modal) {
      toggleModal(false);
    }
  });
</script>