<?php 
$pageTitle = 'Dashboard'; 
$stats = [
    'vehicles' => 0,
    'available_vehicles' => 0,
    'active_trips' => 0,
    'user_accounts' => 0,
    'drivers' => 0,
    'completed_passengers' => 0,
];
$recentActivity = [];
$vehicleBreakdown = ['active' => 0, 'maintenance' => 0, 'inactive' => 0];
$databaseError = '';
try {
    require_once __DIR__ . '/../config/database.php';
    $stats['vehicles'] = (int)$pdo->query("SELECT COUNT(*) FROM vehicles")->fetchColumn();
    $stats['available_vehicles'] = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status = 'active'")->fetchColumn();
    $stats['active_trips'] = (int)$pdo->query("SELECT COUNT(*) FROM trips WHERE trip_status = 'ongoing'")->fetchColumn();
    $stats['user_accounts'] = (int)$pdo->query("SELECT COUNT(*) FROM campusride_users")->fetchColumn();
    $stats['drivers'] = (int)$pdo->query("SELECT COUNT(*) FROM drivers")->fetchColumn();
    $currentMonth = date('Y-m-01');
    $passengerStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(passenger_count),0) FROM trips
         WHERE trip_status='completed' AND trip_date>=?"
    );
    $passengerStmt->execute([$currentMonth]);
    $stats['completed_passengers'] = (int)$passengerStmt->fetchColumn();
    foreach (array_keys($vehicleBreakdown) as $vehicleStatus) {
        $statusStmt = $pdo->prepare("SELECT COUNT(*) FROM vehicles WHERE status=?");
        $statusStmt->execute([$vehicleStatus]);
        $vehicleBreakdown[$vehicleStatus] = (int)$statusStmt->fetchColumn();
    }
    $recentActivity = $pdo->query(
        "SELECT action, details, created_at FROM activity_logs ORDER BY created_at DESC LIMIT 5"
    )->fetchAll();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $databaseError = 'Dashboard information is temporarily unavailable.';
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
  }

  /* Welcome Section */
  .welcome-section {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 30px;
  }

  .welcome-section h2 {
    font-family: 'Poppins', sans-serif;
    font-size: 25px;
    margin: 0 0 7px;
    color: var(--text-dark);
  }

  .welcome-section p {
    color: var(--text-light);
    margin: 0;
    font-size: 14px;
  }

  .date-display {
    background: var(--light-bg);
    color: var(--text-dark);
    padding: 12px 18px;
    border: 1px solid var(--secondary);
    border-radius: 10px;
    font-size: 13px;
    font-weight: 500;
  }

  .date-display i {
    color: var(--primary);
    margin-right: 6px;
  }

  /* Section Headings */
  .section-heading {
    font-family: 'Poppins', sans-serif;
    font-size: 17px;
    margin: 0 0 17px;
    color: var(--text-dark);
  }

  /* Statistics Cards */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 30px;
  }

  .stat-card {
    background: var(--white);
    padding: 22px;
    border-radius: 13px;
    border: 1px solid var(--border);
    border-top: 4px solid var(--secondary);
    display: flex;
    justify-content: space-between;
    align-items: center;
    min-height: 125px;
    transition: 0.3s;
  }

  .stat-card:hover {
    transform: translateY(-4px);
    border-top-color: var(--primary);
    box-shadow: 0 8px 20px rgba(123, 146, 104, 0.14);
  }

  .stat-info p {
    color: var(--text-light);
    font-size: 13px;
    margin: 0 0 10px;
  }

  .stat-info h3 {
    font-size: 27px;
    margin: 0;
    font-family: 'Poppins', sans-serif;
    color: var(--text-dark);
  }

  .stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: var(--light-bg);
    border: 1px solid var(--accent);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
  }

  /* Dashboard Layout */
  .dashboard-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
    margin-bottom: 25px;
  }

  .dashboard-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px;
    min-width: 0;
  }

  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
  }

  .card-header h3 {
    font-family: 'Poppins', sans-serif;
    font-size: 16px;
    margin: 0;
  }

  .view-link {
    color: var(--primary);
    background: var(--light-bg);
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    text-decoration: none;
    font-weight: 600;
    transition: 0.2s;
  }

  .view-link:hover {
    background: var(--accent);
    color: var(--text-dark);
  }

  /* Chart Placeholders */
  .chart-placeholder {
    height: 260px;
    background: rgba(251, 249, 202, 0.25);
    border: 1.5px dashed var(--secondary);
    border-radius: 10px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    color: var(--text-light);
    text-align: center;
    gap: 10px;
  }

  .chart-placeholder i {
    font-size: 32px;
    color: var(--primary);
  }

  .chart-placeholder p {
    margin: 0;
    font-size: 13px;
  }

  /* Request Table */
  .table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 8px;
    border: 1px solid var(--border);
  }

  .request-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
  }

  .request-table th {
    background: var(--light-bg);
    color: var(--text-dark);
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    padding: 14px;
    border-bottom: 2px solid var(--secondary);
  }

  .request-table td {
    padding: 15px 14px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
  }

  .request-table tbody tr:hover {
    background: rgba(242, 240, 152, 0.2);
  }

  .request-table tbody tr:last-child td {
    border-bottom: none;
  }

  .empty-row {
    height: 120px;
    text-align: center !important;
    color: var(--text-light);
  }

  /* Quick Actions */
  .quick-actions {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
  }

  .action-link {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 18px 15px;
    text-decoration: none;
    color: var(--text-dark);
    display: flex;
    align-items: center;
    gap: 12px;
    transition: 0.3s;
  }

  .action-link:hover {
    border-color: var(--primary);
    background: var(--light-bg);
    transform: translateY(-3px);
  }

  .action-link i {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: var(--accent);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    transition: 0.3s;
  }

  .action-link:hover i {
    background: var(--primary);
    color: var(--light-bg);
  }

  .action-link span {
    font-size: 13px;
    font-weight: 600;
  }

  /* Responsive Design */
  @media (max-width: 1100px) {
    .stats-grid {
      grid-template-columns: repeat(2, 1fr);
    }
    .quick-actions {
      grid-template-columns: repeat(2, 1fr);
    }
  }

  @media (max-width: 768px) {
    .main-content {
      margin-left: 0;
      padding: 95px 18px 25px;
    }
    .dashboard-grid {
      grid-template-columns: 1fr;
    }
    .welcome-section h2 {
      font-size: 21px;
    }
  }

  @media (max-width: 480px) {
    .stats-grid {
      grid-template-columns: 1fr;
    }
    .quick-actions {
      grid-template-columns: 1fr;
    }
    .date-display {
      width: 100%;
    }
    .dashboard-card {
      padding: 16px;
    }
  }
</style>

<main class="main-content">
  <!-- Welcome Section -->
  <section class="welcome-section">
    <div>
      <h2>Welcome to CampusMove AI</h2>
      <p>Manage campus transportation and fleet operations from one place.</p>
    </div>
    <div class="date-display">
      <i class="fa-regular fa-calendar"></i> <?php echo date('d F Y'); ?>
    </div>
  </section>

  <!-- Statistics Cards -->
  <section>
    <h3 class="section-heading">Fleet Overview</h3>
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-info">
          <p>Total Vehicles</p>
          <h3><?= (int)$stats['vehicles'] ?></h3>
        </div>
        <div class="stat-icon">
          <i class="fa-solid fa-bus"></i>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-info">
          <p>Available Vehicles</p>
          <h3><?= (int)$stats['available_vehicles'] ?></h3>
        </div>
        <div class="stat-icon">
          <i class="fa-solid fa-circle-check"></i>
        </div>
      </div>

      <div class="stat-card">
        <div class="stat-info">
          <p>Active Trips</p>
          <h3><?= (int)$stats['active_trips'] ?></h3>
        </div>
        <div class="stat-icon">
          <i class="fa-solid fa-route"></i>
        </div>
      </div>

        <div class="stat-card">
          <div class="stat-info">
            <p>Registered Drivers</p>
            <h3><?= (int)$stats['drivers'] ?></h3>
          </div>
          <div class="stat-icon">
            <i class="fa-solid fa-id-card"></i>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-info">
            <p>User Accounts</p>
            <h3><?= (int)$stats['user_accounts'] ?></h3>
          </div>
          <div class="stat-icon">
            <i class="fa-solid fa-users"></i>
          </div>
        </div>
    </div>
  </section>

  <section class="dashboard-card" style="margin-bottom: 25px;">
    <div class="card-header">
      <h3>Recent Admin Activity</h3>
    </div>
    <div class="table-wrapper">
      <table class="request-table">
        <thead>
          <tr><th>Activity</th><th>Details</th><th>Time</th></tr>
        </thead>
        <tbody>
          <?php if ($databaseError !== ''): ?>
            <tr><td colspan="3" class="empty-row"><?= htmlspecialchars($databaseError) ?></td></tr>
          <?php elseif (!$recentActivity): ?>
            <tr><td colspan="3" class="empty-row">No admin activities recorded yet.</td></tr>
          <?php else: ?>
            <?php foreach ($recentActivity as $activity): ?>
              <tr>
                <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $activity['action']))) ?></td>
                <td><?= htmlspecialchars($activity['details'] ?? '') ?></td>
                <td><?= htmlspecialchars($activity['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Charts Section -->
  <section class="dashboard-grid">
    <div class="dashboard-card">
      <div class="card-header">
        <h3>Vehicle Status Overview</h3>
        <a href="adminvehicles.php" class="view-link">View Details</a>
      </div>
      <div class="chart-placeholder">
        <i class="fa-solid fa-chart-pie"></i>
        <p>Available: <?= (int)$vehicleBreakdown['active'] ?> · Maintenance: <?= (int)$vehicleBreakdown['maintenance'] ?> · Inactive: <?= (int)$vehicleBreakdown['inactive'] ?></p>
      </div>
    </div>

    <div class="dashboard-card">
      <div class="card-header">
        <h3>Transportation Analytics</h3>
        <a href="analytics.php" class="view-link">View Analytics</a>
      </div>
      <div class="chart-placeholder">
        <i class="fa-solid fa-chart-column"></i>
        <p><?= (int)$stats['completed_passengers'] ?> passengers across completed trips this month.</p>
      </div>
    </div>
  </section>

  <!-- Quick Actions -->
  <section>
    <h3 class="section-heading">Quick Actions</h3>
    <div class="quick-actions">
      <a href="adminvehicles.php" class="action-link">
        <i class="fa-solid fa-plus-circle"></i>
        <span>Add Vehicle</span>
      </a>
      <a href="drivers.php" class="action-link">
        <i class="fa-solid fa-user-plus"></i>
        <span>Add Driver</span>
      </a>
    </div>
  </section>
</main>