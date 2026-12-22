
<?php
session_start();

// Redirect already logged-in users
if (isset($_SESSION['user_id'])) {
    header("Location: home.php");
    exit;
}

$error = "";

// Database connection
try {
    require_once __DIR__ . '/config/database.php';
} catch (Throwable $e) {
    error_log($e->getMessage());
    $error = "Database connection failed. Please try again later.";
}

// Generate CSRF token
if (empty($_SESSION['login_token'])) {
    $_SESSION['login_token'] = bin2hex(random_bytes(32));
}

// Process login
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['login_token'], $token)) {
        $error = "Invalid request. Please refresh the page and try again.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
        $error = "Please enter a valid email and password.";
    } else {
        $stmt = $pdo->prepare("
            SELECT id, full_name, email, password
            FROM campusride_users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];

            unset($_SESSION['login_token']);

            header("Location: home.php");
            exit;

        } else {
            $error = "Incorrect email or password. Please try again.";
        }
    }
}

$pageTitle = "Login | CampusRide";
?>

<style>
:root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --background: #FBF9CA;
    --dark: #263322;
}

.login-section {
    min-height: 80vh;
    background: var(--background);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 55px 20px;
}

.login-wrapper {
    width: 100%;
    max-width: 950px;
    min-height: 530px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: white;
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 12px 35px rgba(0,0,0,0.10);
}

.login-banner {
    background: linear-gradient(145deg, var(--primary), var(--secondary));
    padding: 50px 35px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    color: white;
}

.login-logo {
    font-size: 45px;
    margin-bottom: 20px;
}

.login-banner h1 {
    font-size: 34px;
    margin-bottom: 15px;
}

.login-banner p {
    line-height: 1.8;
    font-size: 15px;
    color: #f7f9f3;
}

.login-features {
    margin-top: 30px;
}

.login-features div {
    margin: 15px 0;
    font-size: 14px;
}

.login-form-area {
    padding: 55px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-form-area h2 {
    color: var(--dark);
    font-size: 29px;
    margin-bottom: 8px;
}

.login-subtitle {
    color: #777;
    font-size: 14px;
    margin-bottom: 30px;
}

.login-group {
    margin-bottom: 20px;
}

.login-group label {
    display: block;
    font-weight: 600;
    color: var(--dark);
    font-size: 14px;
    margin-bottom: 9px;
}

.login-group input {
    width: 100%;
    padding: 14px;
    border: 1px solid #dce3d5;
    border-radius: 9px;
    font-size: 14px;
    outline: none;
}

.login-group input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(123,146,104,0.12);
}

.password-wrapper {
    position: relative;
}

.password-wrapper input {
    padding-right: 65px;
}

.show-password {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: var(--primary);
    font-weight: 600;
    cursor: pointer;
}

.login-options {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 5px 0 24px;
    font-size: 13px;
}

.remember-option {
    display: flex;
    align-items: center;
    gap: 7px;
    color: #666;
}

.login-btn {
    width: 100%;
    padding: 15px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.login-btn:hover {
    background: #627a51;
    transform: translateY(-2px);
}

.register-link {
    text-align: center;
    margin-top: 25px;
    color: #777;
    font-size: 14px;
}

.register-link a {
    color: var(--primary);
    font-weight: 700;
    text-decoration: none;
}

.login-error {
    background: #ffe8e8;
    color: #a12b2b;
    padding: 12px;
    border-radius: 8px;
    font-size: 13px;
    margin-bottom: 20px;
}

@media(max-width: 750px) {
    .login-wrapper {
        grid-template-columns: 1fr;
    }

    .login-banner {
        padding: 35px 25px;
    }

    .login-banner h1 {
        font-size: 27px;
    }

    .login-features {
        margin-top: 15px;
    }

    .login-form-area {
        padding: 35px 25px;
    }
}
</style>

<section class="login-section">

    <div class="login-wrapper">

        <!-- Left Side -->
        <div class="login-banner">

            <div class="login-logo">🚌</div>

            <h1>Welcome to CampusRide</h1>

            <p>
                Your campus transportation companion.
                Sign in to manage your account, explore routes,
                and enjoy a smarter travel experience.
            </p>

            <div class="login-features">
                <div>✓ Explore campus routes</div>
                <div>✓ Track your bus</div>
                <div>✓ Convenient student travel</div>
            </div>

        </div>

        <!-- Right Side -->
        <div class="login-form-area">

            <h2>Sign In</h2>

            <p class="login-subtitle">
                Enter your account details to continue.
            </p>

            <?php if ($error): ?>
                <div class="login-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['login_token']) ?>"
                >

                <div class="login-group">
                    <label>Email Address</label>
                    <input
                        type="email"
                        name="email"
                        placeholder="Enter your email"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="login-group">
                    <label>Password</label>

                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required
                        >

                        <button
                            type="button"
                            class="show-password"
                            onclick="togglePassword()"
                        >
                            Show
                        </button>
                    </div>
                </div>

                <div class="login-options">
                    <label class="remember-option">
                        <input type="checkbox" name="remember">
                        Remember me
                    </label>
                </div>

                <button type="submit" class="login-btn">
                    Login to CampusRide →
                </button>

            </form>

            <div class="register-link">
                Don't have an account?
                <a href="register.php">Create Account</a>
            </div>

        </div>

    </div>

</section>

<script>
function togglePassword() {
    const password = document.getElementById("password");
    const button = document.querySelector(".show-password");

    if (password.type === "password") {
        password.type = "text";
        button.textContent = "Hide";
    } else {
        password.type = "password";
        button.textContent = "Show";
    }
}
</script>
