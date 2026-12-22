<?php 
$pageTitle = 'Reports & Exports'; 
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

  /* Quick Report Templates Grid */
  .templates-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 25px;
    width: 100%;
  }

  .template-card {
    background: var(--white);
    padding: 20px;
    border-radius: 13px;
    border: 1px solid var(--border);
    border-top: 4px solid var(--secondary);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 14px;
    transition: 0.3s;
  }

  .template-card:hover {
    transform: translateY(-3px);
    border-top-color: var(--primary);
    box-shadow: 0 8px 20px rgba(123, 146, 104, 0.14);
  }

  .tpl-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 10px;
  }

  .tpl-icon {
    width: 44px;
    height: 44px;
    border-radius: 11px;
    background: var(--light-bg);
    border: 1px solid var(--accent);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
  }

  .template-card h4 {
    font-family: 'Poppins', sans-serif;
    font-size: 15px;
    margin: 0 0 5px;
  }

  .template-card p {
    font-size: 12px;
    color: var(--text-light);
    margin: 0;
    line-height: 1.4;
  }

  .btn-tpl {
    background: var(--light-bg);
    color: var(--primary);
    border: 1px solid var(--secondary);
    padding: 8px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: 0.2s;
  }

  .btn-tpl:hover {
    background: var(--accent);
    color: var(--text-dark);
  }

  /* Custom Generator Card */
  .card-box {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 22px;
    margin-bottom: 25px;
    width: 100%;
  }

  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--border);
  }

  .card-header h3 {
    font-family: 'Poppins', sans-serif;
    font-size: 16px;
    margin: 0;
  }

  .generator-form {
    display: grid;
    grid-template-columns: 1.4fr 1fr 1fr 1fr auto;
    gap: 14px;
    align-items: end;
    width: 100%;
  }

  .form-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 6px;
  }

  .form-group select,
  .form-group input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 9px;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    background: var(--white);
    color: var(--text-dark);
    outline: none;
  }

  .form-group select:focus,
  .form-group input:focus {
    border-color: var(--primary);
    background: rgba(251, 249, 202, 0.2);
  }

  /* Reports History Table - Full Width */
  .table-wrapper {
    width: 100%;
    overflow-x: auto;
    border-radius: 8px;
    border: 1px solid var(--border);
  }

  .report-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: auto;
  }

  .report-table th {
    background: var(--light-bg);
    color: var(--text-dark);
    font-size: 12px;
    font-weight: 600;
    text-align: left;
    padding: 14px 16px;
    border-bottom: 2px solid var(--secondary);
    white-space: nowrap;
  }

  .report-table td {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border);
    font-size: 13px;
    vertical-align: middle;
  }

  .report-table th:last-child,
  .report-table td:last-child {
    text-align: right;
  }

  .report-table tbody tr:hover {
    background: rgba(242, 240, 152, 0.2);
  }

  .report-table tbody tr:last-child td {
    border-bottom: none;
  }

  .empty-row {
    height: 150px;
    text-align: center !important;
    color: var(--text-light);
    font-size: 13px;
  }

  .badge-format {
    padding: 4px 10px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 700;
    display: inline-block;
  }

  .fmt-pdf {
    background: var(--accent);
    color: var(--text-dark);
    border: 1px solid #d5d065;
  }

  .fmt-csv {
    background: rgba(156, 182, 135, 0.28);
    color: #3f5732;
    border: 1px solid var(--secondary);
  }

  .btn-download {
    background: var(--white);
    border: 1px solid var(--border);
    color: var(--primary);
    padding: 7px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: 0.2s;
  }

  .btn-download:hover {
    background: var(--light-bg);
    border-color: var(--primary);
  }

  @media (max-width: 1150px) {
    .templates-grid { grid-template-columns: repeat(2, 1fr); }
    .generator-form { grid-template-columns: 1fr 1fr; }
  }

  @media (max-width: 768px) {
    .main-content {
      margin-left: 0;
      width: 100%;
      padding: 95px 18px 25px;
    }
  }

  @media (max-width: 520px) {
    .templates-grid { grid-template-columns: 1fr; }
    .generator-form { grid-template-columns: 1fr; }
  }
</style>

<main class="main-content">
  <!-- Header -->
  <section class="page-header">
    <div>
      <h2>Reports &amp; Exports</h2>
      <p>Generate database-backed fleet summaries, driver duty sheets, maintenance costs, and trip records.</p>
    </div>
    <button class="btn-primary" onclick="window.print()">
      <i class="fa-solid fa-print"></i> Print Summary View
    </button>
  </section>

  <!-- Quick Report Templates -->
  <section class="templates-grid">
    <div class="template-card">
      <div>
        <div class="tpl-top">
          <h4>Monthly Trip Log</h4>
          <div class="tpl-icon"><i class="fa-solid fa-route"></i></div>
        </div>
        <p>Trip records, route assignments, passenger counts, and trip status for the selected period.</p>
      </div>
      <button class="btn-tpl" onclick="quickExport('Monthly_Trip_Log')">
        <i class="fa-solid fa-file-csv"></i> Export CSV
      </button>
    </div>

    <div class="template-card">
      <div>
        <div class="tpl-top">
          <h4>Fuel &amp; Mileage</h4>
          <div class="tpl-icon"><i class="fa-solid fa-gas-pump"></i></div>
        </div>
        <p>Fuel-use records are not available in the current database schema.</p>
      </div>
      <button class="btn-tpl" onclick="quickExport('Fuel_Mileage_Report')">
        <i class="fa-solid fa-file-csv"></i> Export CSV
      </button>
    </div>

    <div class="template-card">
      <div>
        <div class="tpl-top">
          <h4>Driver Duty Roster</h4>
          <div class="tpl-icon"><i class="fa-solid fa-id-card"></i></div>
        </div>
        <p>Driver contacts, vehicle assignments, and completed trip counts.</p>
      </div>
      <button class="btn-tpl" onclick="quickExport('Driver_Duty_Roster')">
        <i class="fa-solid fa-file-csv"></i> Export CSV
      </button>
    </div>

    <div class="template-card">
      <div>
        <div class="tpl-top">
          <h4>Maintenance Cost</h4>
          <div class="tpl-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
        </div>
        <p>Itemized workshop expenses, parts replaced, and upcoming service dues.</p>
      </div>
      <button class="btn-tpl" onclick="quickExport('Maintenance_Cost_Report')">
        <i class="fa-solid fa-file-csv"></i> Export CSV
      </button>
    </div>
  </section>

  <!-- Custom Report Builder -->
  <section class="card-box">
    <div class="card-header">
      <h3>Custom Report Generator</h3>
      <span style="font-size: 12px; color: var(--text-light);">Select parameters to build a new report</span>
    </div>

    <form class="generator-form" onsubmit="generateCustomReport(event)">
      <div class="form-group">
        <label for="repCategory">Report Category</label>
        <select id="repCategory" required>
          <option value="Fleet_Utilization_Occupancy">Fleet Utilization &amp; Occupancy</option>
          <option value="Fuel_Expense_Audit">Fuel &amp; Expense Audit</option>
          <option value="Maintenance_Cost_Report">Maintenance &amp; Service History</option>
        </select>
      </div>

      <div class="form-group">
        <label for="startDate">From Date</label>
        <input type="date" id="startDate" required>
      </div>

      <div class="form-group">
        <label for="endDate">To Date</label>
        <input type="date" id="endDate" required>
      </div>

      <div class="form-group">
        <label for="repFormat">File Format</label>
        <select id="repFormat">
          <option value="CSV">CSV Spreadsheet (.csv)</option>
          <option value="PDF">PDF Document (.pdf)</option>
        </select>
      </div>

      <button type="submit" class="btn-primary">
        <i class="fa-solid fa-file-arrow-down"></i> Generate
      </button>
    </form>
  </section>

  <!-- Generated Reports Archive -->
  <section class="card-box">
    <div class="card-header">
      <h3>Report Availability</h3>
      <span style="font-size: 12px; color: var(--text-light);">Reports are generated from live records and downloaded immediately</span>
    </div>

    <div class="table-wrapper">
      <table class="report-table" id="reportsTable">
        <thead>
          <tr>
            <th>Report Name</th>
            <th>Date Range</th>
            <th>Generated On</th>
            <th>Format</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td colspan="5" class="empty-row">
              Report archives are not stored because the existing database has no report archive table.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>
</main>

<script>
  function generateCustomReport(e) {
    e.preventDefault();
    const category = document.getElementById('repCategory').value;
    const start = document.getElementById('startDate').value;
    const end = document.getElementById('endDate').value;
    const format = document.getElementById('repFormat').value;
    const url = new URL('export_report.php', window.location.href);
    url.searchParams.set('report', category);
    url.searchParams.set('startDate', start);
    url.searchParams.set('endDate', end);
    url.searchParams.set('format', format === 'PDF' ? 'print' : 'csv');
    window.location.href = url.toString();
  }

  function quickExport(report) {
    const now = new Date();
    const today = [
      now.getFullYear(),
      String(now.getMonth() + 1).padStart(2, '0'),
      String(now.getDate()).padStart(2, '0')
    ].join('-');
    const monthStart = today.slice(0, 8) + '01';
    const url = new URL('export_report.php', window.location.href);
    url.searchParams.set('report', report);
    url.searchParams.set('startDate', monthStart);
    url.searchParams.set('endDate', today);
    window.location.href = url.toString();
  }
</script>