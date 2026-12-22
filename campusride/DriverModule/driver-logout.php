<?php
// Start the session to access current driver session data
session_start();

unset(
    $_SESSION['driver_id'],
    $_SESSION['driver_code'],
    $_SESSION['driver_name'],
    $_SESSION['driver_role'],
    $_SESSION['trip_status'],
    $_SESSION['trip_start_time'],
    $_SESSION['trip_end_time']
);

if (empty($_SESSION)) {
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Driver Logged Out - CampusMove AI</title>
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
      background: linear-gradient(135deg, var(--light-bg) 0%, #f4f7ee 55%, rgba(156, 182, 135, 0.25) 100%);
      color: var(--text-dark);
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    .logout-card {
      background: var(--white);
      border: 1px solid var(--border);
      border-top: 5px solid var(--primary);
      border-radius: 16px;
      padding: 40px 32px;
      max-width: 420px;
      width: 100%;
      text-align: center;
      box-shadow: 0 12px 30px rgba(123, 146, 104, 0.15);
    }

    .icon-circle {
      width: 68px;
      height: 68px;
      margin: 0 auto 20px;
      border-radius: 50%;
      background: var(--light-bg);
      border: 2px solid var(--accent);
      color: var(--primary);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 28px;
    }

    .role-badge {
      display: inline-block;
      background: var(--light-bg);
      border: 1px solid var(--secondary);
      color: var(--primary);
      font-size: 11px;
      font-weight: 700;
      padding: 3px 10px;
      border-radius: 20px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      margin-bottom: 10px;
    }

    h2 {
      font-family: 'Poppins', sans-serif;
      font-size: 22px;
      margin: 0 0 8px;
      color: var(--text-dark);
    }

    p {
      font-size: 14px;
      color: var(--text-light);
      margin: 0 0 24px;
      line-height: 1.5;
    }

    .btn-login {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      width: 100%;
      background: var(--primary);
      color: var(--white);
      text-decoration: none;
      padding: 12px 20px;
      border-radius: 10px;
      font-size: 14px;
      font-weight: 600;
      transition: 0.25s;
    }

    .btn-login:hover {
      background: #687d56;
      transform: translateY(-2px);
      box-shadow: 0 6px 15px rgba(123, 146, 104, 0.25);
    }
  </style>
</head>
<body>

  <div class="logout-card">
    <div class="icon-circle">
      <i class="fa-solid fa-right-from-bracket"></i>
    </div>
    <span class="role-badge">Driver Session Ended</span>
    <h2>Duty Shift Completed</h2>
    <p>You have been safely signed out of the CampusMove AI Driver Portal and your duty status is set to Off Duty.</p>
    <a href="driver-login.php" class="btn-login">
      <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In Again
    </a>
  </div>

</body>
</html>