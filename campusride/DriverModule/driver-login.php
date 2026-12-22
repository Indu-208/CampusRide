<?php
session_start();

// Redirect if driver is already logged in
if (isset($_SESSION['driver_id'])) {
    header('Location: driver.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? ''); // Driver Code or Phone Number
    $driverPassword = $_POST['password'] ?? '';

    if (empty($identifier) || empty($driverPassword)) {
        $error = 'Please enter your email, Driver ID, or Phone Number and password.';
    } else {
        require_once __DIR__ . '/../config/database.php';

        try {
            $stmt = $pdo->prepare("
                SELECT d.id, d.license_number, d.availability,
                       u.full_name, u.password, u.email, u.phone
                FROM drivers d
                JOIN campusride_users u ON u.id = d.user_id
                WHERE d.license_number = :identifier
                   OR u.phone = :phone
                   OR u.email = :email
                LIMIT 1
            ");
            $stmt->execute([
                ':identifier' => $identifier,
                ':phone' => $identifier,
                ':email' => $identifier
            ]);
            $driver = $stmt->fetch();

            if ($driver && password_verify($driverPassword, $driver['password'])) {
                unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
                $_SESSION['driver_id']   = $driver['id'];
                $_SESSION['driver_code'] = $driver['license_number'];
                $_SESSION['driver_name'] = $driver['full_name'];
                $_SESSION['driver_role'] = 'driver';
                
                session_regenerate_id(true);
                header('Location: driver.php');
                exit;
            } else {
                $error = 'Invalid email, Driver ID, or Phone Number or password.';
            }
        } catch (PDOException $e) {
            error_log('Driver Login Error: ' . $e->getMessage());
            $error = 'System error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Driver Sign In - CampusMove AI</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
      background: linear-gradient(135deg, var(--light-bg) 0%, #f4f7ee 55%, rgba(156, 182, 135, 0.28) 100%);
      color: var(--text-dark);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .login-wrapper {
      display: grid;
      grid-template-columns: 1fr 1.15fr;
      max-width: 860px;
      width: 100%;
      background: var(--white);
      border: 1px solid var(--border);
      border-radius: 18px;
      overflow: hidden;
      box-shadow: 0 15px 40px rgba(123, 146, 104, 0.16);
    }

    /* Left Brand Panel */
    .brand-panel {
      background: linear-gradient(160deg, var(--primary) 0%, #5f754e 100%);
      color: var(--white);
      padding: 45px 36px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .brand-badge {
      display: inline-flex;
      align-items: center;
      gap: 10px;
      background: rgba(251, 249, 202, 0.16);
      border: 1px solid rgba(242, 240, 152, 0.4);
      padding: 8px 14px;
      border-radius: 10px;
      width: fit-content;
      font-size: 13px;
      font-weight: 600;
      color: var(--light-bg);
    }

    .brand-content h1 {
      font-family: 'Poppins', sans-serif;
      font-size: 26px;
      margin: 22px 0 12px;
      line-height: 1.25;
    }

    .brand-content p {
      font-size: 14px;
      line-height: 1.6;
      color: rgba(255, 255, 255, 0.88);
      margin: 0;
    }

    .feature-pills {
      display: flex;
      flex-direction: column;
      gap: 12px;
      margin-top: 28px;
    }

    .pill-item {
      display: flex;
      align-items: center;
      gap: 10px;
      font-size: 13px;
      color: var(--light-bg);
    }

    .pill-item i {
      width: 28px;
      height: 28px;
      border-radius: 7px;
      background: var(--accent);
      color: var(--text-dark);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      flex-shrink: 0;
    }

    /* Right Form Panel */
    .form-panel {
      padding: 45px 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .form-header {
      margin-bottom: 24px;
    }

    .role-tag {
      display: inline-block;
      background: var(--light-bg);
      border: 1px solid var(--secondary);
      color: var(--primary);
      font-size: 11px;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 20px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 8px;
    }

    .form-header h2 {
      font-family: 'Poppins', sans-serif;
      font-size: 23px;
      margin: 0 0 6px;
      color: var(--text-dark);
    }

    .form-header p {
      font-size: 13px;
      color: var(--text-light);
      margin: 0;
    }

    .error-alert {
      background: #fee2e2;
      border: 1px solid #fecaca;
      color: #b91c1c;
      padding: 11px 14px;
      border-radius: 9px;
      font-size: 13px;
      margin-bottom: 18px;
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .form-group {
      margin-bottom: 18px;
    }

    .form-group label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      margin-bottom: 7px;
      color: var(--text-dark);
    }

    .input-wrap {
      position: relative;
    }

    .input-wrap i.left-icon {
      position: absolute;
      left: 14px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--primary);
      font-size: 14px;
    }

    .input-wrap input {
      width: 100%;
      padding: 12px 40px 12px 40px;
      border: 1px solid var(--border);
      border-radius: 10px;
      font-size: 13px;
      font-family: 'Inter', sans-serif;
      color: var(--text-dark);
      outline: none;
      transition: 0.2s;
    }

    .input-wrap input:focus {
      border-color: var(--primary);
      background: rgba(251, 249, 202, 0.25);
    }

    .toggle-pass {
      position: absolute;
      right: 13px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: var(--text-light);
      cursor: pointer;
      font-size: 14px;
    }

    .form-options {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 12px;
      margin-bottom: 22px;
    }

    .remember-label {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      color: var(--text-light);
      cursor: pointer;
    }

    .remember-label input {
      accent-color: var(--primary);
    }

    .switch-role-link {
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
    }

    .switch-role-link:hover {
      text-decoration: underline;
    }

    .btn-submit {
      width: 100%;
      background: var(--primary);
      color: var(--white);
      border: none;
      padding: 13px;
      border-radius: 10px;
      font-family: 'Inter', sans-serif;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: 0.25s;
    }

    .btn-submit:hover {
      background: #687d56;
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(123, 146, 104, 0.25);
    }

    @media (max-width: 780px) {
      .login-wrapper {
        grid-template-columns: 1fr;
      }
      .brand-panel {
        padding: 30px 26px;
      }
      .form-panel {
        padding: 32px 26px;
      }
    }
  </style>
</head>
<body>

  <div class="login-wrapper">
    <!-- Left Brand Info -->
    <div class="brand-panel">
      <div>
        <div class="brand-badge">
          <i class="fa-solid fa-steering-wheel"></i> CampusMove AI
        </div>
        <div class="brand-content">
          <h1>Driver Duty &amp; Trip Portal</h1>
          <p>Access your daily assigned shuttle schedules, live route stops, and trip dispatch updates in real time.</p>
        </div>

        <div class="feature-pills">
          <div class="pill-item">
            <i class="fa-solid fa-route"></i>
            <span>View Assigned Campus Routes &amp; Stops</span>
          </div>
          <div class="pill-item">
            <i class="fa-solid fa-play"></i>
            <span>One-Tap Trip Start &amp; Completion</span>
          </div>
          <div class="pill-item">
            <i class="fa-solid fa-bell"></i>
            <span>Instant Dispatch &amp; Shift Alerts</span>
          </div>
        </div>
      </div>

      <div style="font-size: 11px; color: rgba(251, 249, 202, 0.75); margin-top: 25px;">
        &copy; <?php echo date('Y'); ?> CampusMove AI Driver Operations
      </div>
    </div>

    <!-- Right Sign-In Form -->
    <div class="form-panel">
      <div class="form-header">
        <span class="role-tag">Driver Portal</span>
        <h2>Driver Sign In</h2>
        <p>Enter your Driver ID or registered phone number to start your shift.</p>
      </div>

      <?php if (!empty($error)): ?>
        <div class="error-alert">
          <i class="fa-solid fa-circle-exclamation"></i>
          <span><?php echo htmlspecialchars($error); ?></span>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="form-group">
        <div class="form-group">
          <label for="identifier">Email, Driver ID, or Phone Number</label>
          <div class="input-wrap">
            <i class="fa-solid fa-id-badge left-icon"></i>
            <input type="text" id="identifier" name="identifier" placeholder="Enter email, Driver ID, or Phone Number" value="<?php echo htmlspecialchars($_POST['identifier'] ?? ''); ?>" required>
          </div>
        </div>

        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-wrap">
            <i class="fa-solid fa-lock left-icon"></i>
            <input type="password" id="password" name="password" placeholder="Enter your password" required>
            <button type="button" class="toggle-pass" onclick="togglePassword()" aria-label="Toggle Password">
              <i class="fa-solid fa-eye" id="eyeIcon"></i>
            </button>
          </div>
        </div>

        <div class="form-options">
          <label class="remember-label">
            <input type="checkbox" name="remember"> Keep me signed in
          </label>
          <a href="../AdminModule/adminlogin.php" class="switch-role-link">Admin Login &rarr;</a>
        </div>

        <button type="submit" class="btn-submit">
          <i class="fa-solid fa-right-to-bracket"></i> Start Duty Session
        </button>
      </form>
    </div>
  </div>

  <script>
    function togglePassword() {
      const passInput = document.getElementById('password');
      const eyeIcon = document.getElementById('eyeIcon');
      if (passInput.type === 'password') {
        passInput.type = 'text';
        eyeIcon.className = 'fa-solid fa-eye-slash';
      } else {
        passInput.type = 'password';
        eyeIcon.className = 'fa-solid fa-eye';
      }
    }
  </script>

</body>
</html>