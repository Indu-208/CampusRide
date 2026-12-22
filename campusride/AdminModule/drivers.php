<?php 
$pageTitle = 'Driver Management'; 
$drivers = [];
$vehicles = [];
$driverStats = ['total' => 0, 'available' => 0, 'on_trip' => 0, 'unavailable' => 0];
$driverError = '';
try {
    require_once __DIR__ . '/../config/database.php';
    $drivers = $pdo->query(
        "SELECT d.id,d.license_number,d.experience_years,d.availability,
                u.full_name,u.email,u.phone,
                (SELECT MIN(v.id) FROM vehicles v WHERE v.driver_id=d.id) AS vehicle_id,
                (SELECT GROUP_CONCAT(DISTINCT v.vehicle_number ORDER BY v.vehicle_number SEPARATOR ', ')
                 FROM vehicles v WHERE v.driver_id=d.id) AS vehicle_number,
                (SELECT GROUP_CONCAT(DISTINCT r.route_name ORDER BY r.route_name SEPARATOR ', ')
                 FROM vehicles v LEFT JOIN routes r ON r.id=v.route_id WHERE v.driver_id=d.id) AS route_name
         FROM drivers d
         LEFT JOIN campusride_users u ON u.id=d.user_id
         ORDER BY d.id ASC"
    )->fetchAll();
    $vehicles = $pdo->query(
        "SELECT id,vehicle_number,vehicle_name
         FROM vehicles
         ORDER BY vehicle_name ASC"
    )->fetchAll();
    $driverStats = $pdo->query(
        "SELECT COUNT(*) AS total,
                COALESCE(SUM(availability='available'),0) AS available,
                COALESCE(SUM(availability='on_trip'),0) AS on_trip,
                COALESCE(SUM(availability='unavailable'),0) AS unavailable
         FROM drivers"
    )->fetch();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $driverError = 'Driver information is temporarily unavailable.';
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

  /* Main Card & Filter Bar */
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

  /* Drivers Table - Full Width */
  .table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 8px;
    border: 1px solid var(--border);
  }

  .driver-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
  }

  .driver-table th {
    background: var(--light-bg);
    color: var(--text-dark);
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    padding: 14px 16px;
    border-bottom: 2px solid var(--secondary);
    white-space: nowrap;
  }

  .driver-table td {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
    vertical-align: middle;
  }

  .driver-table th:last-child,
  .driver-table td:last-child {
    text-align: right;
  }

  .driver-table tbody tr:hover {
    background: rgba(242, 240, 152, 0.2);
  }

  .driver-table tbody tr:last-child td {
    border-bottom: none;
  }

  .empty-row {
    height: 150px;
    text-align: center !important;
    color: var(--text-light);
    font-size: 13px;
  }

  /* Add Driver Modal */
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
    max-width: 500px;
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
    font-size: 18px;
    color: var(--text-light);
    cursor: pointer;
  }

  .modal-body {
    padding: 22px;
    display: grid;
    gap: 15px;
  }

  .form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 6px;
    color: var(--text-dark);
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
    color: var(--text-dark);
  }

  .btn-secondary:hover {
    background: #f5f5f5;
  }

  /* Responsive */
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
      <h2>Driver Management</h2>
      <p>View, register, and manage campus fleet drivers and shift statuses.</p>
    </div>
    <button class="btn-primary" onclick="newDriver()">
      <i class="fa-solid fa-user-plus"></i> Add New Driver
    </button>
  </section>

  <!-- Driver Stats -->
  <section class="stats-grid">
    <div class="stat-card">
      <div class="stat-info">
        <p>Total Drivers</p>
        <h3><?= (int)$driverStats['total'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-id-card"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Available Now</p>
        <h3><?= (int)$driverStats['available'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-user-check"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>On Active Trip</p>
        <h3><?= (int)$driverStats['on_trip'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-steering-wheel"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Off Duty / Leave</p>
        <h3><?= (int)$driverStats['unavailable'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-user-clock"></i>
      </div>
    </div>
  </section>

  <!-- Drivers Directory -->
  <section class="content-card">
    <div class="filter-bar">
      <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="driverSearch" placeholder="Search by driver name, ID, or license..." onkeyup="filterDrivers()">
      </div>

      <select id="statusFilter" class="filter-select" onchange="filterDrivers()">
        <option value="all">All Statuses</option>
        <option value="available">Available</option>
        <option value="on_trip">On Trip</option>
        <option value="unavailable">Unavailable</option>
      </select>
    </div>

    <div class="table-wrapper">
      <table class="driver-table" id="driverTable">
        <thead>
          <tr>
            <th>Driver</th>
            <th>License Number</th>
            <th>Phone Number</th>
            <th>Assigned Vehicle</th>
            <th>Status</th>
            <th>Assigned Route</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($driverError !== ''): ?>
            <tr><td colspan="7" class="empty-row"><?= htmlspecialchars($driverError) ?></td></tr>
          <?php elseif (!$drivers): ?>
            <tr><td colspan="7" class="empty-row">No drivers registered yet.</td></tr>
          <?php else: ?>
            <?php foreach ($drivers as $driver): ?>
              <tr data-status="<?= htmlspecialchars($driver['availability']) ?>">
                <td><?= htmlspecialchars($driver['full_name'] ?: 'Not linked') ?></td>
                <td><?= htmlspecialchars($driver['license_number']) ?></td>
                <td><?= htmlspecialchars($driver['phone'] ?: 'Not available') ?></td>
                <td><?= htmlspecialchars($driver['vehicle_number'] ?: 'Not assigned') ?></td>
                <td><span class="badge"><?= htmlspecialchars(ucfirst(str_replace('_',' ', $driver['availability']))) ?></span></td>
                <td><?= htmlspecialchars($driver['route_name'] ?: 'Not assigned') ?></td>
                <td>
                  <button type="button" class="btn-secondary"
                          data-driver="<?= htmlspecialchars(json_encode($driver, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8') ?>"
                          onclick="editDriver(this)">Edit</button>
                  <?php if ($driver['availability'] !== 'unavailable'): ?>
                    <form action="process_driver.php" method="POST" style="display:inline">
                      <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="action" value="deactivate">
                      <input type="hidden" name="driver_id" value="<?= (int)$driver['id'] ?>">
                      <button type="submit" class="btn-secondary">Deactivate</button>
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

<!-- Add Driver Modal -->
<div class="modal-overlay" id="driverModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3>Register New Driver</h3>
      <button class="close-modal" onclick="toggleModal(false)">&times;</button>
    </div>

    <form action="process_driver.php" method="POST">
      <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="driver_id" id="driverId">
      <input type="hidden" name="action" id="driverAction" value="create">
      <div class="modal-body">
        <div class="form-group">
          <label for="driver_name">Full Name</label>
          <input type="text" id="driver_name" name="driver_name" placeholder="Enter driver's full name" required>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
          </div>
          <div class="form-group">
            <label for="phone_number">Phone Number</label>
            <input type="tel" id="phone_number" name="phone_number" maxlength="20" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" minlength="8" required>
          </div>
          <div class="form-group">
            <label for="experience_years">Experience (years)</label>
            <input type="number" id="experience_years" name="experience_years" min="0">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="license_number">License Number</label>
            <input type="text" id="license_number" name="license_number" placeholder="Enter license number" required>
          </div>

        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="assigned_vehicle">Assign Vehicle (Optional)</label>
            <select id="assigned_vehicle" name="assigned_vehicle">
              <option value="">-- Unassigned --</option>
              <?php foreach ($vehicles as $vehicle): ?>
                <option value="<?= (int)$vehicle['id'] ?>">
                  <?= htmlspecialchars($vehicle['vehicle_name'] . ' (' . $vehicle['vehicle_number'] . ')') ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="status">Initial Status</label>
            <select id="status" name="status">
              <option value="available">Available</option>
              <option value="on_trip">On Trip</option>
              <option value="unavailable">Unavailable</option>
            </select>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="toggleModal(false)">Cancel</button>
        <button type="submit" name="add_driver" class="btn-primary">Save Driver</button>
      </div>
    </form>
  </div>
</div>

<script>
  function toggleModal(show) {
    const modal = document.getElementById('driverModal');
    modal.classList.toggle('active', show);
  }

  function newDriver() {
    const form = document.querySelector('#driverModal form');
    form.reset();
    document.getElementById('driverId').value = '';
    document.getElementById('driverAction').value = 'create';
    document.querySelector('#driverModal h3').textContent = 'Register New Driver';
    document.getElementById('password').required = true;
    document.getElementById('password').placeholder = 'Set driver password';
    toggleModal(true);
  }

  function editDriver(button) {
    const driver = JSON.parse(button.dataset.driver);
    document.getElementById('driverId').value = driver.id;
    document.getElementById('driverAction').value = 'update';
    document.getElementById('driver_name').value = driver.full_name || '';
    document.getElementById('email').value = driver.email || '';
    document.getElementById('phone_number').value = driver.phone || '';
    document.getElementById('license_number').value = driver.license_number || '';
    document.getElementById('experience_years').value = driver.experience_years || 0;
    document.getElementById('assigned_vehicle').value = driver.vehicle_id || '';
    document.getElementById('status').value = driver.availability;
    document.getElementById('password').value = '';
    document.getElementById('password').required = false;
    document.getElementById('password').placeholder = 'Leave blank to keep current password';
    document.querySelector('#driverModal h3').textContent = 'Edit Driver';
    toggleModal(true);
  }

  function filterDrivers() {
    const searchVal = document.getElementById('driverSearch').value.toLowerCase();
    const statusVal = document.getElementById('statusFilter').value.toLowerCase();
    const rows = document.querySelectorAll('#driverTable tbody tr');

    rows.forEach(row => {
      if (row.querySelector('.empty-row')) return;
      const text = row.innerText.toLowerCase();
      const matchesSearch = text.includes(searchVal);
      const matchesStatus = statusVal === 'all' || row.dataset.status === statusVal;

      row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
    });
  }

  window.addEventListener('click', function(e) {
    const modal = document.getElementById('driverModal');
    if (e.target === modal) {
      toggleModal(false);
    }
  });
</script>