<?php
$pageTitle = 'Transportation Analytics';
$period = $_GET['period'] ?? 'month';
if (!in_array($period, ['week', 'month', 'semester'], true)) {
    $period = 'month';
}
$days = ['week' => 6, 'month' => 29, 'semester' => 179][$period];
$rangeStart = date('Y-m-d', strtotime('-' . $days . ' days'));
$rangeEnd = date('Y-m-d');
$analyticsStats = ['trips' => 0, 'passengers' => 0, 'occupancy' => 0, 'maintenance_cost' => 0];
$ridershipLabels = [];
$ridershipData = [];
$fleetCounts = ['ongoing' => 0, 'available' => 0, 'maintenance' => 0, 'inactive' => 0];
$maintenanceLabels = [];
$maintenanceCosts = [];
$topRoutes = [];
$analyticsError = '';
try {
    require_once __DIR__ . '/../config/database.php';
    $statsStmt = $pdo->prepare(
        "SELECT COUNT(*) AS trips, COALESCE(SUM(t.passenger_count),0) AS passengers,
                COALESCE(AVG(t.passenger_count / NULLIF(v.capacity,0)) * 100,0) AS occupancy
         FROM trips t LEFT JOIN vehicles v ON v.id=t.vehicle_id
         WHERE t.trip_status='completed' AND t.trip_date BETWEEN ? AND ?"
    );
    $statsStmt->execute([$rangeStart, $rangeEnd]);
    $analyticsStats = array_merge($analyticsStats, $statsStmt->fetch(PDO::FETCH_ASSOC) ?: []);
    $costStmt = $pdo->prepare(
        "SELECT COALESCE(SUM(cost),0) FROM maintenance_records WHERE maintenance_date BETWEEN ? AND ?"
    );
    $costStmt->execute([$rangeStart, $rangeEnd]);
    $analyticsStats['maintenance_cost'] = (float)$costStmt->fetchColumn();

    $dailyStmt = $pdo->prepare(
        "SELECT trip_date, COALESCE(SUM(passenger_count),0) AS passengers
         FROM trips WHERE trip_status='completed' AND trip_date BETWEEN ? AND ?
         GROUP BY trip_date ORDER BY trip_date"
    );
    $dailyStmt->execute([$rangeStart, $rangeEnd]);
    foreach ($dailyStmt->fetchAll(PDO::FETCH_ASSOC) as $day) {
        $ridershipLabels[] = date('M j', strtotime($day['trip_date']));
        $ridershipData[] = (int)$day['passengers'];
    }

    $fleetCounts['ongoing'] = (int)$pdo->query(
        "SELECT COUNT(DISTINCT v.id) FROM vehicles v
         JOIN trips t ON t.vehicle_id=v.id AND t.trip_status='ongoing'"
    )->fetchColumn();
    $fleetCounts['available'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM vehicles v WHERE v.status='active'
         AND NOT EXISTS (SELECT 1 FROM trips t WHERE t.vehicle_id=v.id AND t.trip_status='ongoing')"
    )->fetchColumn();
    $fleetCounts['maintenance'] = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status='maintenance'")->fetchColumn();
    $fleetCounts['inactive'] = (int)$pdo->query("SELECT COUNT(*) FROM vehicles WHERE status='inactive'")->fetchColumn();

    $costByVehicle = $pdo->prepare(
        "SELECT v.vehicle_number, COALESCE(SUM(m.cost),0) AS total_cost
         FROM vehicles v LEFT JOIN maintenance_records m ON m.vehicle_id=v.id
              AND m.maintenance_date BETWEEN ? AND ?
         GROUP BY v.id ORDER BY total_cost DESC, v.vehicle_number LIMIT 8"
    );
    $costByVehicle->execute([$rangeStart, $rangeEnd]);
    foreach ($costByVehicle->fetchAll(PDO::FETCH_ASSOC) as $vehicleCost) {
        $maintenanceLabels[] = $vehicleCost['vehicle_number'];
        $maintenanceCosts[] = (float)$vehicleCost['total_cost'];
    }

    $routeStmt = $pdo->prepare(
        "SELECT r.route_code, r.route_name, COUNT(t.id) AS trip_count,
                COALESCE(SUM(t.passenger_count),0) AS passengers,
                COALESCE(AVG(t.passenger_count / NULLIF(v.capacity,0)) * 100,0) AS load_factor
         FROM routes r
         LEFT JOIN trips t ON t.route_id=r.id AND t.trip_status='completed'
              AND t.trip_date BETWEEN ? AND ?
         LEFT JOIN vehicles v ON v.id=t.vehicle_id
         GROUP BY r.id ORDER BY load_factor DESC, trip_count DESC LIMIT 5"
    );
    $routeStmt->execute([$rangeStart, $rangeEnd]);
    $topRoutes = $routeStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log($e->getMessage());
    $analyticsError = 'Analytics information is temporarily unavailable.';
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

  .header-controls {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }

  .date-select {
    padding: 10px 14px;
    border: 1px solid var(--border);
    border-radius: 9px;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    background: var(--white);
    color: var(--text-dark);
    outline: none;
    cursor: pointer;
  }

  .btn-primary {
    background: var(--primary);
    color: var(--white);
    border: none;
    padding: 10px 18px;
    border-radius: 9px;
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

  /* KPI Grid */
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
    margin: 0 0 6px;
  }

  .stat-info h3 {
    font-size: 25px;
    margin: 0 0 4px;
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

  /* Charts Grid */
  .charts-row {
    display: grid;
    grid-template-columns: 1.6fr 1fr;
    gap: 22px;
    margin-bottom: 25px;
    width: 100%;
  }

  .charts-row-equal {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
    margin-bottom: 25px;
    width: 100%;
  }

  .chart-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px;
    min-width: 0;
    width: 100%;
  }

  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
  }

  .card-header h3 {
    font-family: 'Poppins', sans-serif;
    font-size: 16px;
    margin: 0;
  }

  .card-tag {
    background: var(--light-bg);
    border: 1px solid var(--border);
    font-size: 11px;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: 20px;
    color: var(--primary);
  }

  .canvas-box {
    position: relative;
    height: 270px;
    width: 100%;
  }

  /* Route Performance Table */
  .table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 8px;
    border: 1px solid var(--border);
  }

  .analytics-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
  }

  .analytics-table th {
    background: var(--light-bg);
    color: var(--text-dark);
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    padding: 12px 14px;
    border-bottom: 2px solid var(--secondary);
  }

  .analytics-table td {
    padding: 13px 14px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
  }

  .analytics-table tbody tr:last-child td {
    border-bottom: none;
  }

  .empty-row {
    height: 180px;
    text-align: center !important;
    color: var(--text-light);
    font-size: 13px;
  }

  @media (max-width: 1100px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .charts-row, .charts-row-equal { grid-template-columns: 1fr; }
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
  }
</style>

<main class="main-content">
  <!-- Header -->
  <section class="page-header">
    <div>
      <h2>Transportation Analytics</h2>
      <p>Monitor completed-trip ridership, fleet status, service costs, and route efficiency.</p>
    </div>
    <div class="header-controls">
      <form method="GET" action="analytics.php">
        <select class="date-select" id="timeRange" name="period" onchange="this.form.submit()">
          <option value="week" <?= $period === 'week' ? 'selected' : '' ?>>Last 7 Days</option>
          <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Last 30 Days</option>
          <option value="semester" <?= $period === 'semester' ? 'selected' : '' ?>>Last 180 Days</option>
        </select>
      </form>
      <a class="btn-primary" href="export_report.php?report=Monthly_Trip_Log&amp;startDate=<?= urlencode($rangeStart) ?>&amp;endDate=<?= urlencode($rangeEnd) ?>">
        <i class="fa-solid fa-file-export"></i> Export Report
      </a>
    </div>
  </section>

  <!-- KPI Summary -->
  <section class="stats-grid">
    <div class="stat-card">
      <div class="stat-info">
        <p>Total Trips Completed</p>
        <h3 id="kpiTrips"><?= (int)$analyticsStats['trips'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-route"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Total Passengers</p>
        <h3 id="kpiPassengers"><?= (int)$analyticsStats['passengers'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-users"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Avg. Occupancy Rate</p>
        <h3 id="kpiOccupancy"><?= number_format((float)$analyticsStats['occupancy'], 1) ?>%</h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-chair"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Maintenance Cost</p>
        <h3 id="kpiFuel">₹<?= number_format((float)$analyticsStats['maintenance_cost'], 2) ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-gas-pump"></i>
      </div>
    </div>
  </section>

  <!-- Primary Charts -->
  <section class="charts-row">
    <div class="chart-card">
      <div class="card-header">
        <h3>Passenger Ridership</h3>
        <span class="card-tag"><?= htmlspecialchars($rangeStart . ' to ' . $rangeEnd) ?></span>
      </div>
      <div class="canvas-box">
        <canvas id="ridershipChart"></canvas>
      </div>
    </div>

    <div class="chart-card">
      <div class="card-header">
        <h3>Fleet Status Distribution</h3>
        <span class="card-tag">Live Fleet</span>
      </div>
      <div class="canvas-box">
        <canvas id="fleetPieChart"></canvas>
      </div>
    </div>
  </section>

  <!-- Secondary Charts & Top Routes -->
  <section class="charts-row-equal">
    <div class="chart-card">
      <div class="card-header">
        <h3>Maintenance Cost by Vehicle (₹)</h3>
        <span class="card-tag"><?= htmlspecialchars($rangeStart . ' to ' . $rangeEnd) ?></span>
      </div>
      <div class="canvas-box">
        <canvas id="fuelBarChart"></canvas>
      </div>
    </div>

    <div class="chart-card">
      <div class="card-header">
        <h3>Top Performing Campus Routes</h3>
        <span class="card-tag">By Load Factor</span>
      </div>
      <div class="table-wrapper">
        <table class="analytics-table">
          <thead>
            <tr>
              <th>Route</th>
              <th>Trips</th>
              <th>Passengers</th>
              <th>Load Factor</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($analyticsError !== ''): ?>
              <tr><td colspan="4" class="empty-row"><?= htmlspecialchars($analyticsError) ?></td></tr>
            <?php elseif (!$topRoutes): ?>
              <tr><td colspan="4" class="empty-row">No route analytics data available yet.</td></tr>
            <?php else: ?>
              <?php foreach ($topRoutes as $route): ?>
                <tr>
                  <td><?= htmlspecialchars($route['route_code'] . ' - ' . $route['route_name']) ?></td>
                  <td><?= (int)$route['trip_count'] ?></td>
                  <td><?= (int)$route['passengers'] ?></td>
                  <td><?= number_format((float)$route['load_factor'], 1) ?>%</td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const analyticsData = {
    ridershipLabels: <?= json_encode($ridershipLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
    ridershipValues: <?= json_encode($ridershipData) ?>,
    fleetValues: <?= json_encode([(int)$fleetCounts['ongoing'], (int)$fleetCounts['available'], (int)$fleetCounts['maintenance'], (int)$fleetCounts['inactive']]) ?>,
    maintenanceLabels: <?= json_encode($maintenanceLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>,
    maintenanceValues: <?= json_encode($maintenanceCosts) ?>
  };
  if (window.Chart) {
    const palette = ['#7B9268', '#9CB687', '#F2F098', '#dce3d1'];
    new Chart(document.getElementById('ridershipChart'), {
      type: 'line',
      data: { labels: analyticsData.ridershipLabels, datasets: [{
        label: 'Passengers', data: analyticsData.ridershipValues,
        borderColor: palette[0], backgroundColor: 'rgba(156, 182, 135, 0.25)',
        borderWidth: 3, pointBackgroundColor: palette[2], fill: true, tension: 0.35
      }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true }, x: { grid: { display: false } } } }
    });
    new Chart(document.getElementById('fleetPieChart'), {
      type: 'doughnut',
      data: { labels: ['Active on Route', 'Available / Standby', 'In Maintenance', 'Inactive'], datasets: [{
        data: analyticsData.fleetValues, backgroundColor: palette, borderColor: '#ffffff', borderWidth: 2
      }] },
      options: { responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom' } } }
    });
    new Chart(document.getElementById('fuelBarChart'), {
      type: 'bar',
      data: { labels: analyticsData.maintenanceLabels, datasets: [{
        label: 'Maintenance Cost (₹)', data: analyticsData.maintenanceValues,
        backgroundColor: palette, borderRadius: 6
      }] },
      options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true }, x: { grid: { display: false } } } }
    });
  }
</script>