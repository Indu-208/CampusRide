<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Administrator authentication required.');
}

$report = $_GET['report'] ?? '';
$format = $_GET['format'] ?? 'csv';
$startDate = $_GET['startDate'] ?? date('Y-m-01');
$endDate = $_GET['endDate'] ?? date('Y-m-d');
$dateValue = DateTime::createFromFormat('!Y-m-d', $startDate);
$endValue = DateTime::createFromFormat('!Y-m-d', $endDate);
if (
    !$dateValue || $dateValue->format('Y-m-d') !== $startDate ||
    !$endValue || $endValue->format('Y-m-d') !== $endDate ||
    $startDate > $endDate || !in_array($format, ['csv', 'print'], true)
) {
    http_response_code(400);
    exit('Invalid report parameters.');
}

require_once __DIR__ . '/../config/database.php';
$range = [$startDate, $endDate];
$reports = [
    'Monthly_Trip_Log' => [
        'title' => 'Trip Log',
        'columns' => ['Trip ID', 'Date', 'Start Time', 'End Time', 'Route', 'Vehicle', 'Driver', 'Passengers', 'Status'],
        'sql' => "SELECT t.id, t.trip_date, t.start_time, t.end_time, r.route_name,
                         v.vehicle_number, u.full_name, t.passenger_count, t.trip_status
                  FROM trips t
                  LEFT JOIN routes r ON r.id=t.route_id
                  LEFT JOIN vehicles v ON v.id=t.vehicle_id
                  LEFT JOIN drivers d ON d.id=t.driver_id
                  LEFT JOIN campusride_users u ON u.id=d.user_id
                  WHERE t.trip_date BETWEEN ? AND ?
                  ORDER BY t.trip_date DESC, t.start_time DESC",
        'range' => true
    ],
    'Fleet_Utilization_Occupancy' => [
        'title' => 'Fleet Utilization and Occupancy',
        'columns' => ['Vehicle Number', 'Vehicle', 'Capacity', 'Trips Completed', 'Passengers', 'Average Occupancy Percent', 'Status'],
        'sql' => "SELECT v.vehicle_number, v.vehicle_name, v.capacity,
                         COUNT(t.id) AS completed_trips,
                         COALESCE(SUM(t.passenger_count),0) AS passengers,
                         CASE WHEN COUNT(t.id)=0 OR v.capacity=0 THEN 0
                              ELSE ROUND(100 * AVG(t.passenger_count / v.capacity), 2) END AS occupancy_percent,
                         v.status
                  FROM vehicles v
                  LEFT JOIN trips t ON t.vehicle_id=v.id AND t.trip_status='completed'
                       AND t.trip_date BETWEEN ? AND ?
                  GROUP BY v.id
                  ORDER BY v.vehicle_number",
        'range' => true
    ],
    'Maintenance_Cost_Report' => [
        'title' => 'Maintenance Cost',
        'columns' => ['Log ID', 'Date', 'Vehicle Number', 'Vehicle', 'Service', 'Odometer', 'Cost', 'Status'],
        'sql' => "SELECT m.id, m.maintenance_date, v.vehicle_number, v.vehicle_name,
                         m.maintenance_type, m.odometer, m.cost, m.status
                  FROM maintenance_records m
                  JOIN vehicles v ON v.id=m.vehicle_id
                  WHERE m.maintenance_date BETWEEN ? AND ?
                  ORDER BY m.maintenance_date DESC, m.id DESC",
        'range' => true
    ],
    'Driver_Duty_Roster' => [
        'title' => 'Driver Duty Roster',
        'columns' => ['Driver ID', 'Driver', 'License', 'Phone', 'Assigned Vehicle', 'Completed Trips'],
        'sql' => "SELECT d.id, u.full_name, d.license_number, u.phone,
                         GROUP_CONCAT(DISTINCT v.vehicle_number ORDER BY v.vehicle_number SEPARATOR ', '),
                         COUNT(DISTINCT t.id)
                  FROM drivers d
                  LEFT JOIN campusride_users u ON u.id=d.user_id
                  LEFT JOIN vehicles v ON v.driver_id=d.id
                  LEFT JOIN trips t ON t.driver_id=d.id AND t.trip_status='completed'
                       AND t.trip_date BETWEEN ? AND ?
                  GROUP BY d.id
                  ORDER BY u.full_name",
        'range' => true
    ],
    'Vehicle_Fleet_Summary' => [
        'title' => 'Vehicle Fleet Summary',
        'columns' => ['Vehicle ID', 'Vehicle Number', 'Name', 'Model', 'Type', 'Fuel Type', 'Registration', 'Capacity', 'Route', 'Status'],
        'sql' => "SELECT v.id, v.vehicle_number, v.vehicle_name, v.model, v.vehicle_type,
                         v.fuel_type, v.registration_number, v.capacity, r.route_name, v.status
                  FROM vehicles v LEFT JOIN routes r ON r.id=v.route_id ORDER BY v.vehicle_number",
        'range' => false
    ]
];

if (in_array($report, ['Fuel_Mileage_Report', 'Fuel_Expense_Audit'], true)) {
    http_response_code(422);
    exit('Fuel consumption is not recorded in the existing database, so this report cannot be generated.');
}
if (!isset($reports[$report])) {
    http_response_code(400);
    exit('Unknown report type.');
}

$definition = $reports[$report];
try {
    $stmt = $pdo->prepare($definition['sql']);
    $stmt->execute($definition['range'] ? $range : []);
    $rows = $stmt->fetchAll(PDO::FETCH_NUM);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('The report could not be generated.');
}

if ($format === 'print') {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>' .
        htmlspecialchars($definition['title'], ENT_QUOTES, 'UTF-8') .
        '</title><style>body{font-family:Arial,sans-serif;padding:24px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:7px;text-align:left}h1{font-size:20px}@media print{button{display:none}}</style></head><body>';
    echo '<h1>' . htmlspecialchars($definition['title'], ENT_QUOTES, 'UTF-8') . '</h1>';
    echo '<p>' . htmlspecialchars($startDate . ' to ' . $endDate, ENT_QUOTES, 'UTF-8') . '</p><table><thead><tr>';
    foreach ($definition['columns'] as $column) {
        echo '<th>' . htmlspecialchars($column, ENT_QUOTES, 'UTF-8') . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $value) {
            echo '<td>' . htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table><button onclick="window.print()">Print / Save as PDF</button></body></html>';
    exit;
}

function safe_csv_value($value): string
{
    $value = (string)($value ?? '');
    return preg_match('/^[\s]*[=+\-@]/', $value) ? "'" . $value : $value;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_-]/', '_', $report) . '.csv"');
$output = fopen('php://output', 'w');
fputcsv($output, $definition['columns']);
foreach ($rows as $row) {
    fputcsv($output, array_map('safe_csv_value', $row));
}
fclose($output);
