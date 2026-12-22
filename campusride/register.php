
<?php
session_start();

// Redirect logged-in users
if (isset($_SESSION['user_id'])) {
    header("Location: home.php");
    exit;
}

$error = "";
$success = "";

// Database connection
try {
    require_once __DIR__ . '/config/database.php';
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = "Database connection failed. Please try again later.";
}

// CSRF token
if (empty($_SESSION['register_token'])) {
    $_SESSION['register_token'] = bin2hex(random_bytes(32));
}

// Handle registration
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['register_token'], $token)) {
        $error = "Invalid request. Please refresh the page and try again.";

    } elseif (
        $name === "" ||
        $email === "" ||
        $phone === "" ||
        $password === "" ||
        $confirmPassword === ""
    ) {
        $error = "Please fill in all fields.";

    } elseif (strlen($name) < 3 || strlen($name) > 100) {
        $error = "Name must contain between 3 and 100 characters.";

    } elseif (!preg_match("/^[\p{L}\p{M} .'-]+$/u", $name)) {
        $error = "Please enter a valid name.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (!preg_match("/^[0-9]{10}$/", $phone)) {
        $error = "Please enter a valid 10-digit phone number.";

    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";

    } elseif (strlen($password) > 72) {
        $error = "Password must not exceed 72 characters.";

    } elseif (!preg_match("/[A-Z]/", $password) ||
              !preg_match("/[a-z]/", $password) ||
              !preg_match("/[0-9]/", $password)) {
        $error = "Password must include uppercase, lowercase and a number.";

    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";

    } else {

        // Check duplicate email
        $check = $pdo->prepare("
            SELECT id FROM campusride_users WHERE email = ? LIMIT 1
        ");
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = "This email is already registered. Please login.";

        } else {

            // Securely hash password
            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            try {
                $insert = $pdo->prepare("
                    INSERT INTO campusride_users
                    (full_name, email, phone, password)
                    VALUES (?, ?, ?, ?)
                ");

                $insert->execute([
                    $name,
                    $email,
                    $phone,
                    $hashedPassword
                ]);

                unset($_SESSION['register_token']);

                // Redirect to login after successful registration
                header("Location: login.php?registered=1");
                exit;

            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    $error = "This email is already registered.";
                } else {
                    $error = "Registration failed. Please try again.";
                }
            }
        }
    }
}

$pageTitle = "Create Account | CampusRide";
?>

<style>
:root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --background: #FBF9CA;
    --dark: #263322;
}

.register-section {
    min-height: 85vh;
    background: var(--background);
    padding: 55px 20px;
    display: flex;
    justify-content: center;
    align-items: center;
}

.register-wrapper {
    max-width: 1000px;
    width: 100%;
    background: white;
    display: grid;
    grid-template-columns: 0.9fr 1.1fr;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 12px 35px rgba(0,0,0,0.10);
}

.register-banner {
    background: linear-gradient(145deg, var(--primary), var(--secondary));
    color: white;
    padding: 50px 35px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.register-banner .logo {
    font-size: 45px;
    margin-bottom: 20px;
}

.register-banner h1 {
    font-size: 32px;
    margin-bottom: 15px;
}

.register-banner p {
    line-height: 1.8;
    font-size: 15px;
}

.register-benefits {
    margin-top: 30px;
}

.register-benefits div {
    margin: 15px 0;
    font-size: 14px;
}

.register-form-area {
    padding: 45px 40px;
}

.register-form-area h2 {
    color: var(--dark);
    font-size: 28px;
    margin-bottom: 8px;
}

.register-subtitle {
    color: #777;
    font-size: 14px;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 17px;
}

.form-group label {
    display: block;
    color: var(--dark);
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 8px;
}

.form-group input {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #dce3d5;
    border-radius: 9px;
    outline: none;
    font-size: 14px;
    box-sizing: border-box;
}

.form-group input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(123,146,104,0.12);
}

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 65px;
}

.toggle-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--primary);
    font-weight: 600;
    cursor: pointer;
}

.register-btn {
    width: 100%;
    padding: 15px;
    background: var(--primary);
    border: none;
    border-radius: 9px;
    color: white;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 8px;
    transition: 0.3s;
}

.register-btn:hover {
    background: #627a51;
    transform: translateY(-2px);
}

.register-login {
    text-align: center;
    margin-top: 23px;
    color: #777;
    font-size: 14px;
}

.register-login a {
    color: var(--primary);
    text-decoration: none;
    font-weight: 700;
}

.error-message {
    background: #ffe8e8;
    color: #a12b2b;
    padding: 12px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 18px;
}

.password-hint {
    color: #777;
    font-size: 11px;
    margin-top: 6px;
}

@media(max-width: 750px) {
    .register-wrapper {
        grid-template-columns: 1fr;
    }

    .register-banner {
        padding: 30px 25px;
    }

    .register-banner h1 {
        font-size: 26px;
    }

    .register-benefits {
        margin-top: 12px;
    }

    .register-form-area {
        padding: 35px 25px;
    }
}
</style>

<section class="register-section">

    <div class="register-wrapper">

        <!-- Left Side -->
        <div class="register-banner">

            <div class="logo">🚌</div>

            <h1>Join CampusRide</h1>

            <p>
                Create your student account and experience
                smarter campus transportation.
                Explore routes and stay connected.
            </p>

            <div class="register-benefits">
                <div>✓ Quick and easy registration</div>
                <div>✓ Explore available routes</div>
                <div>✓ Access bus tracking</div>
            </div>

        </div>

        <!-- Right Side -->
        <div class="register-form-area">

            <h2>Create Account</h2>

            <p class="register-subtitle">
                Enter your details to get started.
            </p>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['register_token']) ?>"
                >

                <div class="form-group">
                    <label>Full Name</label>
                    <input
                        type="text"
                        name="name"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input
                        type="email"
                        name="email"
                        placeholder="Enter your email address"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input
                        type="tel"
                        name="phone"
                        placeholder="Enter 10-digit mobile number"
                        pattern="[0-9]{10}"
                        maxlength="10"
                        value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label>Password</label>

                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create a password"
                            minlength="8"
                            maxlength="72"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword('password', this)"
                        >
                            Show
                        </button>
                    </div>

                    <div class="password-hint">
                        Minimum 8 characters, including uppercase,
                        lowercase and a number.
                    </div>
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>

                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Re-enter your password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword('confirm_password', this)"
                        >
                            Show
                        </button>
                    </div>
                </div>

                <button type="submit" class="register-btn">
                    Create My Account →
                </button>

            </form>

        </div>

    </div>

</section>

<script>
function togglePassword(id, button) {
    const input = document.getElementById(id);

    if (input.type === "password") {
        input.type = "text";
        button.textContent = "Hide";
    } else {
        input.type = "password";
        button.textContent = "Show";
    }
}
</script>