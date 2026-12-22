<?php
session_start();

/*
|--------------------------------------------------------------------------
| CampusRide Common Login
|--------------------------------------------------------------------------
| Assumed database table: users
| Columns: id, name, email, password, role
|--------------------------------------------------------------------------
*/

// Database connection
$host = "localhost";
$dbname = "campusride_db";
$dbuser = "root";
$dbpass = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed. Please check your database configuration.");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Please enter your email and password.";
    } else {

        try {
            $stmt = $pdo->prepare(
                "SELECT id, name, email, password, role
                 FROM users
                 WHERE email = :email
                 LIMIT 1"
            );

            $stmt->execute(["email" => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user["password"])) {

                $role = strtolower(trim($user["role"]));

                session_regenerate_id(true);

                // Store login information
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["user_name"] = $user["name"];
                $_SESSION["user_email"] = $user["email"];
                $_SESSION["role"] = $role;

                // Redirect according to database role
                switch ($role) {

                    case "admin":
                        header("Location: admin/dashboard.php");
                        exit;

                    case "driver":
                        header("Location: driver/dashboard.php");
                        exit;

                    case "user":
                    case "student":
                        header("Location: home.php");
                        exit;

                    default:
                        session_unset();
                        session_destroy();
                        $error = "Your account has an invalid role.";
                }

            } else {
                $error = "Invalid email or password.";
            }

        } catch (PDOException $e) {
            $error = "Unable to process login. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | CampusRide</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #071B2B, #167D8D);
            padding: 20px;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: #fff;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 10px 35px rgba(0,0,0,.2);
        }

        .brand {
            text-align: center;
            color: #167D8D;
            font-size: 30px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 28px;
        }

        .form-label {
            font-weight: 600;
            color: #071B2B;
        }

        .form-control {
            padding: 12px;
            border-radius: 8px;
        }

        .login-btn {
            width: 100%;
            padding: 12px;
            background: #167D8D;
            border: none;
            color: white;
            font-weight: bold;
            border-radius: 8px;
            margin-top: 12px;
        }

        .login-btn:hover {
            background: #105e6a;
        }

        .register-link {
            text-align: center;
            margin-top: 22px;
        }

        .register-link a {
            color: #167D8D;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="brand">CampusRide</div>

    <p class="subtitle">Login to your account</p>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <div class="mb-3">
            <label class="form-label">Email Address</label>

            <input
                type="email"
                name="email"
                class="form-control"
                placeholder="Enter your email"
                value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                required
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>

            <div class="input-group">
                <input
                    type="password"
                    name="password"
                    id="password"
                    class="form-control"
                    placeholder="Enter your password"
                    required
                >

                <button
                    class="btn btn-outline-secondary"
                    type="button"
                    onclick="togglePassword()">
                    Show
                </button>
            </div>
        </div>

        <button type="submit" class="login-btn">
            Login
        </button>

    </form>

    <div class="register-link">
        Don't have an account?
        <a href="register.php">Register Now</a>
    </div>

</div>

<script>
function togglePassword() {
    const password = document.getElementById("password");

    password.type =
        password.type === "password" ? "text" : "password";
}
</script>

</body>
</html>