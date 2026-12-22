<?php
$pageTitle = 'Fleet Utilization';
$utilizationRows = [];
$utilizationStats = ['overall' => 0, 'active_hours' => 0, 'occupancy' => 0, 'available' => 0];
$utilizationError = '';
$utilizationLabels = [];
$utilizationHours = [];
$unutilizedVehicles = [];
$totalMinutes = 0;
$startDate = date('Y-m-01');
$endDate = date('Y-m-d');
$maxShiftHours = 8;
try {
    require_once __DIR__ . '/../config/database.php';
    $shiftStmt = $pdo->prepare("SELECT setting_value FROM admin_settings WHERE setting_key='max_shift_hours'");
    $shiftStmt->execute();
    $storedShiftHours = filter_var($shiftStmt->fetchColumn(), FILTER_VALIDATE_INT);
    if ($storedShiftHours !== false && $storedShiftHours >= 4 && $storedShiftHours <= 12) {
        $maxShiftHours = $storedShiftHours;
    }
    $daysInPeriod = max(1, (int)date('j'));
    $stmt = $pdo->prepare(
        "SELECT v.id, v.vehicle_number, v.vehicle_name, v.vehicle_type, v.capacity, v.status,
                COUNT(t.id) AS completed_trips,
                COALESCE(SUM(t.passenger_count),0) AS passengers,
                COALESCE(SUM(TIMESTAMPDIFF(MINUTE,t.start_time,t.end_time)),0) AS active_minutes,
                CASE WHEN COUNT(t.id)=0 OR v.capacity=0 THEN 0
                     ELSE 100 * SUM(t.passenger_count) / (COUNT(t.id) * v.capacity) END AS occupancy
         FROM vehicles v
         LEFT JOIN trips t ON t.vehicle_id=v.id AND t.trip_status='completed'
              AND t.trip_date BETWEEN ? AND ?
         GROUP BY v.id ORDER BY v.vehicle_number"
    );
    $stmt->execute([$startDate, $endDate]);
    $utilizationRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalCapacity = 0;
    $totalPassengers = 0;
    $totalMinutes = 0;
    $vehicleCount = count($utilizationRows);
    foreach ($utilizationRows as $row) {
        $trips = (int)$row['completed_trips'];
        $totalPassengers += (int)$row['passengers'];
        $totalCapacity += $trips * (int)$row['capacity'];
        $totalMinutes += (int)$row['active_minutes'];
        $utilizationLabels[] = $row['vehicle_number'];
        $utilizationHours[] = round(((int)$row['active_minutes']) / 60, 2);
        if ($trips === 0 && $row['status'] !== 'inactive') {
            $unutilizedVehicles[] = $row['vehicle_number'];
        }
    }
    $totalHours = $totalMinutes / 60;
    $utilizationStats['active_hours'] = $vehicleCount > 0 ? $totalHours / ($vehicleCount * $daysInPeriod) : 0;
    $utilizationStats['occupancy'] = $totalCapacity > 0 ? 100 * $totalPassengers / $totalCapacity : 0;
    $utilizationStats['overall'] = ($vehicleCount > 0)
        ?         100 * $totalHours / ($vehicleCount * $maxShiftHours * $daysInPeriod)
        : 0;
    $utilizationStats['available'] = (int)$pdo->query(
        "SELECT COUNT(*) FROM vehicles v WHERE v.status='active'
         AND NOT EXISTS (SELECT 1 FROM trips t WHERE t.vehicle_id=v.id AND t.trip_status='ongoing')"
    )->fetchColumn();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $utilizationError = 'Utilization information is temporarily unavailable.';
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

  .filter-select {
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

  /* Charts & Insights Row */
  .util-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 22px;
    margin-bottom: 25px;
    width: 100%;
  }

  .card-box {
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
    height: 260px;
    width: 100%;
  }

  /* Empty Insights State */
  .insight-empty {
    border: 1px dashed var(--secondary);
    border-radius: 10px;
    padding: 45px 18px;
    text-align: center;
    color: var(--text-light);
    background: rgba(251, 249, 202, 0.2);
  }

  .insight-empty i {
    font-size: 28px;
    color: var(--secondary);
    margin-bottom: 8px;
    display: block;
  }

  .insight-empty p {
    margin: 0;
    font-size: 13px;
  }

  /* Vehicle Utilization Table - Full Width */
  .table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 8px;
    border: 1px solid var(--border);
  }

  .util-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
  }

  .util-table th {
    background: var(--light-bg);
    color: var(--text-dark);
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    padding: 14px 16px;
    border-bottom: 2px solid var(--secondary);
    white-space: nowrap;
  }

  .util-table td {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
    vertical-align: middle;
  }

  .util-table tbody tr:hover {
    background: rgba(242, 240, 152, 0.2);
  }

  .util-table tbody tr:last-child td {
    border-bottom: none;
  }

  .empty-row {
    height: 150px;
    text-align: center !important;
    color: var(--text-light);
    font-size: 13px;
  }

  @media (max-width: 1100px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .util-grid { grid-template-columns: 1fr; }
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
      <h2>Fleet Utilization</h2>
      <p>Review completed-trip hours and passenger occupancy recorded this month.</p>
    </div>
    <div class="header-controls">
      <select class="filter-select" id="vehicleTypeFilter" onchange="filterUtilTable()">
        <option value="all">All Vehicle Types</option>
        <option value="bus">Campus Buses</option>
        <option value="van">Shuttle Vans</option>
        <option value="car">Cars</option>
        <option value="other">Other Vehicles</option>
      </select>
      <a class="btn-primary" href="export_report.php?report=Fleet_Utilization_Occupancy&amp;startDate=<?= urlencode($startDate ?? date('Y-m-01')) ?>&amp;endDate=<?= urlencode($endDate ?? date('Y-m-d')) ?>">
        <i class="fa-solid fa-download"></i> Export Summary
      </a>
    </div>
  </section>

  <!-- KPI Cards -->
  <section class="stats-grid">
    <div class="stat-card">
      <div class="stat-info">
        <p>Overall Fleet Utilization</p>
        <h3><?= number_format((float)$utilizationStats['overall'], 1) ?>%</h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-chart-pie"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Avg. Active Hours / Day</p>
        <h3><?= number_format((float)$utilizationStats['active_hours'], 2) ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-clock"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Avg. Seat Occupancy</p>
        <h3><?= number_format((float)$utilizationStats['occupancy'], 1) ?>%</h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-users-rectangle"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Available Vehicles</p>
        <h3><?= (int)$utilizationStats['available'] ?></h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-triangle-exclamation"></i>
      </div>
    </div>
  </section>

  <!-- Chart & AI Insights -->
  <section class="util-grid">
    <div class="card-box">
      <div class="card-header">
        <h3>Recorded Trip Hours by Vehicle</h3>
        <span class="card-tag">Completed trips this month</span>
      </div>
      <div class="canvas-box">
        <canvas id="utilHoursChart"></canvas>
      </div>
    </div>

    <div class="card-box">
      <div class="card-header">
        <h3>Fleet Observations</h3>
        <span class="card-tag">Based on completed trips</span>
      </div>
      <div class="insight-empty">
        <i class="fa-solid fa-wand-magic-sparkles"></i>
        <?php if ($utilizationError !== ''): ?>
          <p><?= htmlspecialchars($utilizationError) ?></p>
        <?php elseif (!$utilizationRows): ?>
          <p>No vehicle records are available.</p>
        <?php elseif (!$totalMinutes): ?>
          <p>No completed trips with recorded durations were found this month.</p>
        <?php elseif ($unutilizedVehicles): ?>
          <p>No completed trips were recorded this month for: <?= htmlspecialchars(implode(', ', $unutilizedVehicles)) ?>.</p>
        <?php else: ?>
          <p>All active fleet vehicles have completed trips with recorded durations this month.</p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Detailed Vehicle Utilization Table -->
  <section class="card-box">
    <div class="card-header">
      <h3>Vehicle-Level Utilization Breakdown</h3>
      <span style="font-size: 12px; color: var(--text-light);">Current Month Metrics</span>
    </div>

    <div class="table-wrapper">
      <table class="util-table" id="utilTable">
        <thead>
          <tr>
            <th>Vehicle</th>
            <th>Type &amp; Capacity</th>
            <th>Trips Completed</th>
            <th>Recorded Trip Hours</th>
            <th>Seat Occupancy</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($utilizationError !== ''): ?>
            <tr><td colspan="6" class="empty-row"><?= htmlspecialchars($utilizationError) ?></td></tr>
          <?php elseif (!$utilizationRows): ?>
            <tr><td colspan="6" class="empty-row">No vehicle utilization data available yet.</td></tr>
          <?php else: ?>
            <?php foreach ($utilizationRows as $row): ?>
              <tr data-type="<?= htmlspecialchars($row['vehicle_type']) ?>">
                <td><?= htmlspecialchars($row['vehicle_name'] . ' (' . $row['vehicle_number'] . ')') ?></td>
                <td><?= htmlspecialchars(ucfirst($row['vehicle_type'])) ?> / <?= (int)$row['capacity'] ?></td>
                <td><?= (int)$row['completed_trips'] ?></td>
                <td><?= number_format(((int)$row['active_minutes']) / 60, 2) ?> hrs</td>
                <td><?= number_format((float)$row['occupancy'], 1) ?>%</td>
                <td><?= htmlspecialchars(ucfirst($row['status'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
  const utilizationLabels = <?= json_encode($utilizationLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
  const utilizationHours = <?= json_encode($utilizationHours) ?>;
  if (window.Chart) {
    new Chart(document.getElementById('utilHoursChart'), {
      type: 'bar',
      data: {
        labels: utilizationLabels,
        datasets: [{
          label: 'Recorded Trip Hours',
          data: utilizationHours,
          backgroundColor: '#7B9268',
          borderRadius: 5
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, title: { display: true, text: 'Hours' }, grid: { color: '#eef2e6' } }
        },
        plugins: { legend: { position: 'bottom' } }
      }
    });
  }

  function filterUtilTable() {
    const val = document.getElementById('vehicleTypeFilter').value;
    const rows = document.querySelectorAll('#utilTable tbody tr');
    rows.forEach(row => {
      if (row.querySelector('.empty-row')) return;
      row.style.display = (val === 'all' || row.dataset.type === val) ? '' : 'none';
    });
  }
</script>