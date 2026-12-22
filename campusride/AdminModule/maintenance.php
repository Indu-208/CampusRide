<?php
$pageTitle = 'Vehicle Maintenance';
$maintenanceRecords = [];
$maintenanceVehicles = [];
$maintenanceStats = ['workshop' => 0, 'upcoming' => 0, 'overdue' => 0, 'monthly_cost' => 0];
$maintenanceError = '';
try {
    require_once __DIR__ . '/../config/database.php';
    $maintenanceRecords = $pdo->query(
        "SELECT m.*, v.vehicle_number, v.vehicle_name
         FROM maintenance_records m
         JOIN vehicles v ON v.id=m.vehicle_id
         ORDER BY m.maintenance_date DESC, m.id DESC"
    )->fetchAll();
    $maintenanceVehicles = $pdo->query(
        "SELECT id, vehicle_name, vehicle_number FROM vehicles
         WHERE status IN ('active','maintenance') ORDER BY vehicle_name"
    )->fetchAll();
    $maintenanceStats['workshop'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM maintenance_records WHERE status='in_progress'"
    )->fetchColumn();
    $maintenanceStats['upcoming'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM maintenance_records WHERE status='scheduled' AND maintenance_date>=CURRENT_DATE()"
    )->fetchColumn();
    $maintenanceStats['overdue'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM maintenance_records WHERE status='scheduled' AND maintenance_date<CURRENT_DATE()"
    )->fetchColumn();
    $maintenanceStats['monthly_cost'] = (float)$pdo->query(
        "SELECT COALESCE(SUM(cost),0) FROM maintenance_records
         WHERE maintenance_date>=DATE_FORMAT(CURRENT_DATE(), '%Y-%m-01')
           AND maintenance_date<DATE_ADD(DATE_FORMAT(CURRENT_DATE(), '%Y-%m-01'), INTERVAL 1 MONTH)"
    )->fetchColumn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $maintenanceError = 'Maintenance information is temporarily unavailable.';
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

  /* Maintenance Table - Full Width */
  .table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 8px;
    border: 1px solid var(--border);
  }

  .maint-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
  }

  .maint-table th {
    background: var(--light-bg);
    color: var(--text-dark);
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    padding: 14px 16px;
    border-bottom: 2px solid var(--secondary);
    white-space: nowrap;
  }

  .maint-table td {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
    vertical-align: middle;
  }

  .maint-table th:last-child,
  .maint-table td:last-child {
    text-align: right;
  }

  .maint-table tbody tr:hover {
    background: rgba(242, 240, 152, 0.2);
  }

  .maint-table tbody tr:last-child td {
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
      <h2>Vehicle Maintenance</h2>
      <p>Track scheduled servicing, repairs, odometer milestones, and fleet upkeep costs.</p>
    </div>
    <button class="btn-primary" onclick="toggleModal(true)">
      <i class="fa-solid fa-wrench"></i> Schedule Service
    </button>
  </section>

  <!-- Maintenance Stats -->
  <section class="stats-grid">
    <div class="stat-card">
      <div class="stat-info">
        <p>In Workshop Now</p>
        <h3><?= (int)$maintenanceStats['workshop'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-screwdriver-wrench"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Upcoming Services</p>
        <h3><?= (int)$maintenanceStats['upcoming'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-calendar-check"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Overdue Alerts</p>
        <h3><?= (int)$maintenanceStats['overdue'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-triangle-exclamation"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Monthly Service Cost</p>
        <h3>₹<?= number_format($maintenanceStats['monthly_cost'], 2) ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-indian-rupee-sign"></i>
      </div>
    </div>
  </section>

  <!-- Maintenance Logs Table -->
  <section class="content-card">
    <div class="filter-bar">
      <div class="search-box">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="maintSearch" placeholder="Search by vehicle, service type, or garage..." onkeyup="filterMaint()">
      </div>

      <select id="statusFilter" class="filter-select" onchange="filterMaint()">
        <option value="all">All Statuses</option>
        <option value="in_progress">In Progress</option>
        <option value="scheduled">Scheduled</option>
        <option value="overdue">Overdue</option>
        <option value="completed">Completed</option>
      </select>
    </div>

    <div class="table-wrapper">
      <table class="maint-table" id="maintTable">
        <thead>
          <tr>
            <th>Log ID</th>
            <th>Vehicle</th>
            <th>Service Type</th>
            <th>Scheduled Date</th>
            <th>Odometer</th>
            <th>Est. Cost</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($maintenanceError !== ''): ?>
            <tr><td colspan="8" class="empty-row"><?= htmlspecialchars($maintenanceError) ?></td></tr>
          <?php elseif (!$maintenanceRecords): ?>
            <tr><td colspan="8" class="empty-row">No maintenance records logged yet. Click <strong>"Schedule Service"</strong> to add one.</td></tr>
          <?php else: ?>
            <?php foreach ($maintenanceRecords as $record):
                $isOverdue = $record['status'] === 'scheduled' && $record['maintenance_date'] < date('Y-m-d');
                $displayStatus = $isOverdue ? 'Overdue' : ucfirst(str_replace('_', ' ', $record['status']));
                $filterStatus = $isOverdue ? 'overdue' : $record['status'];
            ?>
              <tr data-status="<?= htmlspecialchars($filterStatus) ?>">
                <td><?= (int)$record['id'] ?></td>
                <td><?= htmlspecialchars($record['vehicle_name'] . ' (' . $record['vehicle_number'] . ')') ?></td>
                <td><?= htmlspecialchars($record['maintenance_type']) ?></td>
                <td><?= htmlspecialchars($record['maintenance_date']) ?></td>
                <td><?= $record['odometer'] === null ? '—' : number_format((int)$record['odometer']) ?></td>
                <td>₹<?= number_format((float)$record['cost'], 2) ?></td>
                <td><?= htmlspecialchars($displayStatus) ?></td>
                <td>
                  <form action="process_maintenance.php" method="POST" style="display:flex;gap:6px;align-items:center">
                    <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="maintenance_id" value="<?= (int)$record['id'] ?>">
                    <select name="status" aria-label="Maintenance status">
                      <?php foreach (['scheduled' => 'Scheduled', 'in_progress' => 'In Progress', 'completed' => 'Completed'] as $statusValue => $statusLabel): ?>
                        <option value="<?= $statusValue ?>" <?= $record['status'] === $statusValue ? 'selected' : '' ?>><?= $statusLabel ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-secondary">Save</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<!-- Schedule Service Modal -->
<div class="modal-overlay" id="maintModal">
  <div class="modal-box">
    <div class="modal-header">
      <h3>Schedule Vehicle Service</h3>
      <button class="close-modal" onclick="toggleModal(false)">&times;</button>
    </div>

    <form action="process_maintenance.php" method="POST">
      <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="action" value="create">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label for="vehicle_id">Select Vehicle</label>
            <select id="vehicle_id" name="vehicle_id" required>
              <option value="">-- Choose Vehicle --</option>
              <?php foreach ($maintenanceVehicles as $vehicle): ?>
                <option value="<?= (int)$vehicle['id'] ?>"><?= htmlspecialchars($vehicle['vehicle_name'] . ' (' . $vehicle['vehicle_number'] . ')') ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="service_type">Service Category</label>
            <select id="service_type" name="service_type" required>
              <option value="Routine Inspection">Routine Inspection</option>
              <option value="Oil & Filter Change">Oil &amp; Filter Change</option>
              <option value="Tire / Brake Service">Tire / Brake Service</option>
              <option value="Engine / Clutch Repair">Engine / Clutch Repair</option>
              <option value="Pollution & Fitness Renewal">Pollution &amp; Fitness Renewal</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="service_date">Service Date</label>
            <input type="date" id="service_date" name="service_date" required>
          </div>

          <div class="form-group">
            <label for="odometer">Current Odometer (km)</label>
            <input type="number" id="odometer" name="odometer" min="0" placeholder="Enter odometer reading" required>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="est_cost">Estimated Cost (₹)</label>
            <input type="number" step="0.01" id="est_cost" name="est_cost" placeholder="Enter estimated cost" required>
          </div>

          <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
              <option value="Scheduled">Scheduled</option>
              <option value="In Progress">In Progress</option>
              <option value="Completed">Completed</option>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="notes">Service Notes / Workshop Name</label>
          <textarea id="notes" name="notes" rows="2" placeholder="Enter garage name or repair details..."></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn-secondary" onclick="toggleModal(false)">Cancel</button>
        <button type="submit" name="add_service" class="btn-primary">Save Service Log</button>
      </div>
    </form>
  </div>
</div>

<script>
  function toggleModal(show) {
    const modal = document.getElementById('maintModal');
    modal.classList.toggle('active', show);
  }

  function filterMaint() {
    const searchVal = document.getElementById('maintSearch').value.toLowerCase();
    const statusVal = document.getElementById('statusFilter').value.toLowerCase();
    const rows = document.querySelectorAll('#maintTable tbody tr');

    rows.forEach(row => {
      if (row.querySelector('.empty-row')) return;
      const text = row.innerText.toLowerCase();
      const matchesSearch = text.includes(searchVal);
      const matchesStatus = statusVal === 'all' || row.dataset.status === statusVal;

      row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
    });
  }

  window.addEventListener('click', function(e) {
    const modal = document.getElementById('maintModal');
    if (e.target === modal) {
      toggleModal(false);
    }
  });
</script>