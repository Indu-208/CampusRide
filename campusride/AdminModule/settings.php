<?php
$pageTitle = 'Admin Settings';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/adminincludes/adminfunctions.php';
if (!isset($_SESSION['admin_id'])) {
    header('Location: adminlogin.php');
    exit;
}
$settings = [];
try {
    require_once __DIR__ . '/../config/database.php';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_admin_post();
        $group = $_POST['settings_group'] ?? '';
        $values = [];
        if ($group === 'profile') {
            $name = trim($_POST['admin_name'] ?? '');
            $phone = trim($_POST['admin_phone'] ?? '');
            $zone = trim($_POST['campus_zone'] ?? '');
            if ($name === '' || $phone === '') {
                throw new RuntimeException('invalid');
            }
            $values = [
                'profile_admin_name' => $name,
                'profile_admin_phone' => $phone,
                'profile_campus_zone' => $zone
            ];
        } elseif ($group === 'fleet') {
            $gpsInterval = filter_var($_POST['gps_interval'] ?? '', FILTER_VALIDATE_INT);
            $shiftHours = filter_var($_POST['max_shift_hours'] ?? '', FILTER_VALIDATE_INT);
            if (!in_array($gpsInterval, [3, 5, 15], true) || $shiftHours === false || $shiftHours < 4 || $shiftHours > 12) {
                throw new RuntimeException('invalid');
            }
            $values = [
                'gps_interval' => (string)$gpsInterval,
                'max_shift_hours' => (string)$shiftHours
            ];
        } elseif ($group === 'alerts') {
            $ranges = [
                'service_interval_km' => [1000, 100000],
                'service_warning_buffer_km' => [100, 10000],
                'idle_alert_mins' => [5, 240],
                'speed_limit_kmph' => [20, 120],
                'low_occupancy_pct' => [10, 80]
            ];
            foreach ($ranges as $key => $range) {
                $number = filter_var($_POST[$key] ?? '', FILTER_VALIDATE_INT);
                if ($number === false || $number < $range[0] || $number > $range[1]) {
                    throw new RuntimeException('invalid');
                }
                $values[$key] = (string)$number;
            }
            foreach (['alert_overdue_maint', 'alert_geofence_exit', 'alert_low_utilization', 'alert_email_digest'] as $key) {
                $values[$key] = isset($_POST[$key]) ? '1' : '0';
            }
        } else {
            throw new RuntimeException('invalid');
        }

        $pdo->beginTransaction();
        $saveSetting = $pdo->prepare(
            "INSERT INTO admin_settings (setting_key, setting_value)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value), updated_at=CURRENT_TIMESTAMP"
        );
        foreach ($values as $key => $value) {
            $saveSetting->execute([$key, $value]);
        }
        $activityDetails = $group === 'profile'
            ? $group . ' ' . $values['profile_admin_name']
            : $group;
        log_admin_activity($pdo, 'settings_updated', $activityDetails);
        $pdo->commit();
        if ($group === 'profile') {
            $_SESSION['admin_name'] = $values['profile_admin_name'];
        }
        header('Location: settings.php?saved=' . $group);
        exit;
    }

    foreach ($pdo->query("SELECT setting_key, setting_value FROM admin_settings")->fetchAll(PDO::FETCH_ASSOC) as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }
} catch (RuntimeException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: settings.php?error=' . urlencode($e->getMessage()));
    exit;
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    header('Location: settings.php?error=save');
    exit;
}

$isChecked = static function (array $settings, string $key, bool $default = false): string {
    return ($settings[$key] ?? ($default ? '1' : '0')) === '1' ? 'checked' : '';
};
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

  /* Toast Banner */
  .save-toast {
    display: none;
    background: var(--accent);
    border: 1px solid var(--secondary);
    color: var(--text-dark);
    padding: 12px 18px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 20px;
    align-items: center;
    gap: 10px;
    width: 100%;
  }

  .save-toast.show {
    display: flex;
  }

  /* Settings Layout */
  .settings-layout {
    display: grid;
    grid-template-columns: 260px 1fr;
    gap: 24px;
    align-items: start;
    width: 100%;
  }

  /* Settings Sidebar Nav */
  .settings-nav {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 12px;
    display: flex;
    flex-direction: column;
    gap: 6px;
  }

  .nav-tab {
    background: transparent;
    border: none;
    border-radius: 9px;
    padding: 12px 15px;
    text-align: left;
    font-family: 'Inter', sans-serif;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-light);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 11px;
    transition: 0.2s;
  }

  .nav-tab i {
    width: 18px;
    text-align: center;
    font-size: 15px;
  }

  .nav-tab:hover {
    background: var(--light-bg);
    color: var(--text-dark);
  }

  .nav-tab.active {
    background: var(--primary);
    color: var(--white);
  }

  /* Settings Panel */
  .settings-panel {
    display: none;
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 25px;
    width: 100%;
  }

  .settings-panel.active {
    display: block;
  }

  .panel-header {
    padding-bottom: 15px;
    margin-bottom: 20px;
    border-bottom: 1px solid var(--border);
  }

  .panel-header h3 {
    font-family: 'Poppins', sans-serif;
    font-size: 17px;
    margin: 0 0 4px;
  }

  .panel-header p {
    font-size: 13px;
    color: var(--text-light);
    margin: 0;
  }

  /* Profile Avatar Block */
  .profile-banner {
    display: flex;
    align-items: center;
    gap: 18px;
    background: var(--light-bg);
    border: 1px solid var(--border);
    padding: 16px 20px;
    border-radius: 11px;
    margin-bottom: 22px;
  }

  .admin-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--primary);
    color: var(--white);
    border: 3px solid var(--accent);
    font-family: 'Poppins', sans-serif;
    font-size: 20px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  .profile-banner h4 {
    margin: 0 0 3px;
    font-size: 16px;
  }

  .profile-banner span {
    font-size: 12px;
    color: var(--text-light);
  }

  /* Forms */
  .form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 20px;
  }

  .form-group {
    display: flex;
    flex-direction: column;
  }

  .form-group.full {
    grid-column: 1 / -1;
  }

  .form-group label {
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 6px;
    color: var(--text-dark);
  }

  .form-group input,
  .form-group select {
    padding: 10px 13px;
    border: 1px solid var(--border);
    border-radius: 9px;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    outline: none;
    transition: 0.2s;
  }

  .form-group input:focus,
  .form-group select:focus {
    border-color: var(--primary);
    background: rgba(251, 249, 202, 0.2);
  }

  /* Toggle Switches */
  .switch-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 22px;
  }

  .switch-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 14px 16px;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: #fcfdf9;
  }

  .switch-item strong {
    display: block;
    font-size: 13px;
    margin-bottom: 3px;
  }

  .switch-item span {
    font-size: 12px;
    color: var(--text-light);
  }

  .switch-item input[type="checkbox"] {
    width: 18px;
    height: 18px;
    accent-color: var(--primary);
    cursor: pointer;
    flex-shrink: 0;
  }

  .btn-group {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }

  .btn-primary {
    background: var(--primary);
    color: var(--white);
    border: none;
    padding: 11px 22px;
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

  .btn-secondary {
    background: var(--white);
    color: var(--text-dark);
    border: 1px solid var(--border);
    padding: 11px 18px;
    border-radius: 9px;
    font-family: 'Inter', sans-serif;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: 0.2s;
  }

  .btn-secondary:hover {
    background: var(--light-bg);
    border-color: var(--primary);
  }

  @media (max-width: 950px) {
    .settings-layout { grid-template-columns: 1fr; }
    .settings-nav { flex-direction: row; overflow-x: auto; }
    .nav-tab { white-space: nowrap; }
  }

  @media (max-width: 768px) {
    .main-content {
      margin-left: 0;
      width: 100%;
      padding: 95px 18px 25px;
    }
  }

  @media (max-width: 550px) {
    .form-grid { grid-template-columns: 1fr; }
  }
</style>

<main class="main-content">
  <!-- Header -->
  <section class="page-header">
    <div>
      <h2>Admin &amp; System Settings</h2>
      <p>Manage your administrator profile, AI dispatch rules, alert thresholds, and security.</p>
    </div>
  </section>

  <!-- Save Confirmation Banner -->
  <div class="save-toast" id="saveToast">
    <i class="fa-solid fa-circle-check" style="color: var(--primary); font-size: 16px;"></i>
    <span id="toastMsg">Settings saved successfully!</span>
  </div>

  <!-- Settings Workspace -->
  <section class="settings-layout">
    <!-- Navigation Tabs -->
    <aside class="settings-nav">
      <button type="button" class="nav-tab active" onclick="switchTab('profile', this)">
        <i class="fa-solid fa-user-shield"></i> Admin Profile
      </button>
      <button type="button" class="nav-tab" onclick="switchTab('fleet-ai', this)">
        <i class="fa-solid fa-brain"></i> AI &amp; Fleet Rules
      </button>
      <button type="button" class="nav-tab" onclick="switchTab('alerts', this)">
        <i class="fa-solid fa-bell"></i> Alert Thresholds
      </button>
      <button type="button" class="nav-tab" onclick="switchTab('security', this)">
        <i class="fa-solid fa-lock"></i> Security &amp; Password
      </button>
    </aside>

    <!-- 1. Admin Profile Panel -->
    <div class="settings-panel active" id="panel-profile">
      <div class="panel-header">
        <h3>Administrator Profile</h3>
        <p>Update your personal details and campus transport office contact info.</p>
      </div>

      <div class="profile-banner">
        <div class="admin-avatar">AD</div>
        <div>
          <h4><?= htmlspecialchars($settings['profile_admin_name'] ?? ($_SESSION['admin_name'] ?? 'Fleet Administrator')) ?></h4>
          <span>CampusMove AI &bull; Transport Control Room</span>
        </div>
      </div>

      <form method="POST" action="settings.php">
        <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="settings_group" value="profile">
        <div class="form-grid">
          <div class="form-group">
            <label for="adminName">Full Name</label>
            <input type="text" id="adminName" name="admin_name" value="<?= htmlspecialchars($settings['profile_admin_name'] ?? ($_SESSION['admin_name'] ?? 'Fleet Administrator')) ?>" required>
          </div>

          <div class="form-group">
            <label for="adminEmail">Official Email</label>
            <input type="email" id="adminEmail" value="campusride@gmail.com" readonly>
          </div>

          <div class="form-group">
            <label for="adminPhone">Control Room Phone</label>
            <input type="tel" id="adminPhone" name="admin_phone" value="<?= htmlspecialchars($settings['profile_admin_phone'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label for="campusZone">Primary Campus Zone</label>
            <input type="text" id="campusZone" name="campus_zone" value="<?= htmlspecialchars($settings['profile_campus_zone'] ?? '') ?>">
          </div>
        </div>

        <button type="submit" class="btn-primary">
          <i class="fa-solid fa-floppy-disk"></i> Save Profile
        </button>
      </form>
    </div>

    <!-- 2. AI & Fleet Rules Panel -->
    <div class="settings-panel" id="panel-fleet-ai">
      <div class="panel-header">
        <h3>AI Allocation &amp; Fleet Parameters</h3>
        <p>Configure how the AI engine matches vehicles and manages shift limits.</p>
      </div>

      <form method="POST" action="settings.php">
        <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="settings_group" value="fleet">
        <div class="form-grid">
          <div class="form-group">
            <label for="gpsInterval">GPS Telemetry Refresh Rate</label>
            <select id="gpsInterval" name="gps_interval">
              <option value="3" <?= ($settings['gps_interval'] ?? '5') === '3' ? 'selected' : '' ?>>Every 3 Seconds (High Precision)</option>
              <option value="5" <?= ($settings['gps_interval'] ?? '5') === '5' ? 'selected' : '' ?>>Every 5 Seconds (Recommended)</option>
              <option value="15" <?= ($settings['gps_interval'] ?? '5') === '15' ? 'selected' : '' ?>>Every 15 Seconds (Data Saver)</option>
            </select>
          </div>

          <div class="form-group">
            <label for="maxShiftHours">Max Driver Shift Duration (Hours)</label>
            <input type="number" id="maxShiftHours" name="max_shift_hours" min="4" max="12" value="<?= htmlspecialchars($settings['max_shift_hours'] ?? '8') ?>" required>
          </div>
        </div>

        <button type="submit" class="btn-primary">
          <i class="fa-solid fa-floppy-disk"></i> Save Fleet Rules
        </button>
      </form>
    </div>

    <!-- 3. Alert Thresholds Panel -->
    <div class="settings-panel" id="panel-alerts">
      <div class="panel-header">
        <h3>Maintenance, Telemetry &amp; Notification Thresholds</h3>
        <p>Define numeric triggers and automated alert rules for your CampusMove AI control room.</p>
      </div>

      <form method="POST" action="settings.php">
        <input type="hidden" name="admin_csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="settings_group" value="alerts">
        <div class="form-grid">
          <div class="form-group">
            <label for="serviceIntervalKm">Routine Service Interval (km)</label>
            <input type="number" id="serviceIntervalKm" name="service_interval_km" min="1000" step="500" value="<?= htmlspecialchars($settings['service_interval_km'] ?? '5000') ?>" required>
          </div>

          <div class="form-group">
            <label for="serviceWarningBufferKm">Pre-Service Warning Buffer (km before due)</label>
            <input type="number" id="serviceWarningBufferKm" name="service_warning_buffer_km" min="100" step="100" value="<?= htmlspecialchars($settings['service_warning_buffer_km'] ?? '500') ?>" required>
          </div>

          <div class="form-group">
            <label for="idleAlertMins">Idle Vehicle Alert Threshold (Minutes)</label>
            <input type="number" id="idleAlertMins" name="idle_alert_mins" min="5" max="240" value="<?= htmlspecialchars($settings['idle_alert_mins'] ?? '30') ?>" required>
          </div>

          <div class="form-group">
            <label for="speedLimitKmph">Fleet Speed Limit Warning (km/h)</label>
            <input type="number" id="speedLimitKmph" name="speed_limit_kmph" min="20" max="120" value="<?= htmlspecialchars($settings['speed_limit_kmph'] ?? '80') ?>" required>
          </div>

          <div class="form-group full">
            <label for="lowOccupancyPct">Low Seat Occupancy Warning (%)</label>
            <input type="number" id="lowOccupancyPct" name="low_occupancy_pct" min="10" max="80" value="<?= htmlspecialchars($settings['low_occupancy_pct'] ?? '30') ?>" required>
          </div>
        </div>

        <div class="switch-list">
          <div class="switch-item">
            <div>
              <strong>Overdue &amp; Upcoming Maintenance Warnings</strong>
              <span>Flag vehicles automatically when odometer nears or exceeds the scheduled service interval.</span>
            </div>
            <input type="checkbox" name="alert_overdue_maint" <?= $isChecked($settings, 'alert_overdue_maint', true) ?>>
          </div>

          <div class="switch-item">
            <div>
              <strong>Route Deviation &amp; Geofence Alerts</strong>
              <span>Notify admin if an active shuttle deviates from its assigned campus corridor.</span>
            </div>
            <input type="checkbox" name="alert_geofence_exit" <?= $isChecked($settings, 'alert_geofence_exit', true) ?>>
          </div>

          <div class="switch-item">
            <div>
              <strong>AI Underutilization Suggestions</strong>
              <span>Recommend vehicle downsizing when trips fall below the low seat occupancy threshold.</span>
            </div>
            <input type="checkbox" name="alert_low_utilization" <?= $isChecked($settings, 'alert_low_utilization', true) ?>>
          </div>

          <div class="switch-item">
            <div>
              <strong>Daily End-of-Day Summary Digest</strong>
              <span>Compile completed trips, fuel usage, and pending service logs at the end of each day.</span>
            </div>
            <input type="checkbox" name="alert_email_digest" <?= $isChecked($settings, 'alert_email_digest') ?>>
          </div>
        </div>

        <div class="btn-group">
          <button type="submit" class="btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> Save Alert Thresholds
          </button>
          <button type="reset" class="btn-secondary">
            <i class="fa-solid fa-rotate-left"></i> Reset Changes
          </button>
        </div>
      </form>
    </div>

    <!-- 4. Security & Password Panel -->
    <div class="settings-panel" id="panel-security">
      <div class="panel-header">
        <h3>Security &amp; Password</h3>
        <p>Update your administrator login password.</p>
      </div>

      <form onsubmit="showCredentialNotice(event)">
        <div class="form-grid">
          <div class="form-group full">
            <label for="currentPass">Current Password</label>
            <input type="password" id="currentPass" name="curr_pass" placeholder="Enter current password" required>
          </div>

          <div class="form-group">
            <label for="newPass">New Password</label>
            <input type="password" id="newPass" name="new_pass" placeholder="Enter new password" minlength="8" required>
          </div>

          <div class="form-group">
            <label for="confirmPass">Confirm New Password</label>
            <input type="password" id="confirmPass" name="conf_pass" placeholder="Confirm new password" minlength="8" required>
          </div>
        </div>

        <button type="submit" class="btn-primary">
          <i class="fa-solid fa-key"></i> Update Password
        </button>
      </form>
    </div>
  </section>
</main>

<script>
  function switchTab(panelId, btn) {
    document.querySelectorAll('.nav-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.settings-panel').forEach(p => p.classList.remove('active'));

    btn.classList.add('active');
    document.getElementById(`panel-${panelId}`).classList.add('active');
  }

  function showCredentialNotice(e) {
    e.preventDefault();
    document.getElementById('toastMsg').innerText = 'Admin login credentials are managed by the existing authentication configuration and were not changed.';
    document.getElementById('saveToast').classList.add('show');
    setTimeout(() => document.getElementById('saveToast').classList.remove('show'), 5000);
  }
</script>