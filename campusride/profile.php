
<?php
// Start session before accessing session variables
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$pageTitle = "My Profile | CampusRide";

$userId = (int) $_SESSION['user_id'];

try {
    require_once __DIR__ . '/config/database.php';
} catch (Throwable $e) {
    error_log($e->getMessage());
    $profileDbError = "Profile information is temporarily unavailable.";
}

// Fetch user
$stmt = $pdo->prepare(
    "SELECT id, full_name, email, phone, created_at
     FROM campusride_users
     WHERE id = ?"
);

$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header("Location: login.php");
    exit;
}

// CSRF tokens
if (empty($_SESSION['profile_token'])) {
    $_SESSION['profile_token'] = bin2hex(random_bytes(32));
}

if (empty($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}

$message = "";
$messageType = "";

// Update profile
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['update_profile'])) {

    $token = $_POST['profile_token'] ?? '';

    if (!hash_equals($_SESSION['profile_token'], $token)) {

        $message = "Invalid request. Please try again.";
        $messageType = "error";

    } else {

        $name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($name === '' || strlen($name) > 100) {
            $message = "Please enter a valid name.";
            $messageType = "error";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
                  || strlen($email) > 150) {

            $message = "Please enter a valid email.";
            $messageType = "error";

        } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {

            $message = "Enter a valid 10-digit phone number.";
            $messageType = "error";

        } else {

            $check = $pdo->prepare(
                "SELECT id FROM campusride_users
                 WHERE email = ? AND id != ?"
            );

            $check->execute([$email, $userId]);

            if ($check->fetch()) {

                $message = "Email address is already registered.";
                $messageType = "error";

            } else {

                $update = $pdo->prepare(
                    "UPDATE campusride_users
                     SET full_name = ?, email = ?, phone = ?
                     WHERE id = ?"
                );

                $update->execute([
                    $name,
                    $email,
                    $phone,
                    $userId
                ]);

                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;

                $message = "Profile updated successfully!";
                $messageType = "success";

                $stmt->execute([$userId]);
                $user = $stmt->fetch();
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
.profile-section {
    min-height: 80vh;
    padding: 55px 20px;
    background: #FBF9CA;
}

.profile-container {
    max-width: 850px;
    margin: auto;
}

.profile-heading {
    margin-bottom: 25px;
}

.profile-heading h1 {
    font-size: 30px;
    color: #263321;
    margin-bottom: 8px;
}

.profile-heading p {
    color: #777F70;
    font-size: 14px;
}

.profile-card {
    background: white;
    border-radius: 16px;
    padding: 35px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.06);
}

.profile-top {
    display: flex;
    align-items: center;
    gap: 22px;
}

.profile-avatar {
    width: 100px;
    height: 100px;
    flex-shrink: 0;
    border-radius: 50%;
    background: #9CB687;
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 43px;
    border: 4px solid #7B9268;
}

.profile-top h2 {
    color: #263321;
    font-size: 23px;
    margin-bottom: 7px;
}

.profile-top p {
    color: #777F70;
    font-size: 14px;
    margin-top: 5px;
}

.profile-divider {
    border: 0;
    border-top: 1px solid #E5E7D4;
    margin: 28px 0;
}

.profile-form {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.form-group.full {
    grid-column: 1 / -1;
}

.form-group label {
    font-size: 14px;
    font-weight: 600;
    color: #424A3D;
}

.form-group input {
    width: 100%;
    padding: 13px;
    border: 1px solid #DDE2D2;
    border-radius: 8px;
    outline: none;
    font-size: 14px;
}

.form-group input:focus {
    border-color: #7B9268;
    box-shadow: 0 0 0 3px rgba(123,146,104,0.12);
}

.profile-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 10px;
}

.save-btn, .back-btn, .logout-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 13px 22px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    text-decoration: none;
}

.save-btn {
    background: #7B9268;
    color: white;
}

.back-btn {
    background: #F2F5EB;
    color: #526744;
}

.logout-section {
    margin-top: 30px;
    padding-top: 25px;
    border-top: 1px solid #E5E7D4;
}

.logout-section h3 {
    color: #263321;
    font-size: 17px;
    margin-bottom: 8px;
}

.logout-section p {
    color: #777F70;
    font-size: 13px;
    margin-bottom: 15px;
}

.logout-btn {
    background: #A64B43;
    color: white;
}

.message {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.message.success {
    background: #E8F5E9;
    color: #28713A;
}

.message.error {
    background: #FCE8E6;
    color: #B3261E;
}

.account-info {
    color: #777F70;
    font-size: 13px;
    margin-top: 22px;
}

@media(max-width: 600px) {
    .profile-card {
        padding: 22px;
    }

    .profile-form {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .profile-top {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<section class="profile-section">
    <div class="profile-container">

        <div class="profile-heading">
            <h1>My Profile</h1>
            <p>Manage your CampusRide account information.</p>
        </div>

        <div class="profile-card">

            <div class="profile-top">

                <div class="profile-avatar">
                    <i class="fa-solid fa-user"></i>
                </div>

                <div>
                    <h2>
                        <?= htmlspecialchars($user['full_name']) ?>
                    </h2>

                    <p>
                        <?= htmlspecialchars($user['email']) ?>
                    </p>

                    <p>
                        <i class="fa-solid fa-circle-check"
                           style="color:#7B9268"></i>
                        CampusRide Member
                    </p>
                </div>

            </div>

            <hr class="profile-divider">

            <?php if ($message): ?>
                <div class="message <?= $messageType ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <h3 style="margin-bottom:20px;color:#263321;">
                Personal Information
            </h3>

            <form method="POST" class="profile-form">

                <input type="hidden"
                       name="profile_token"
                       value="<?= htmlspecialchars($_SESSION['profile_token']) ?>">

                <div class="form-group full">
                    <label>Full Name</label>
                    <input type="text"
                           name="full_name"
                           value="<?= htmlspecialchars($user['full_name']) ?>"
                           maxlength="100"
                           required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email"
                           name="email"
                           value="<?= htmlspecialchars($user['email']) ?>"
                           maxlength="150"
                           required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="tel"
                           name="phone"
                           value="<?= htmlspecialchars($user['phone'] ?? '') ?>"
                           pattern="[0-9]{10}"
                           maxlength="10"
                           required>
                </div>

                <div class="form-group full">
                    <div class="profile-actions">

                        <button type="submit"
                                name="update_profile"
                                class="save-btn">
                            <i class="fa-solid fa-floppy-disk"></i>
                            Save Changes
                        </button>

                        <a href="<?= BASE_URL ?>/home.php"
                           class="back-btn">
                            <i class="fa-solid fa-house"></i>
                            Back to Home
                        </a>

                    </div>
                </div>

            </form>

            <div class="account-info">
                <i class="fa-solid fa-calendar"></i>
                Account created:
                <?= !empty($user['created_at'])
                    ? date('d M Y', strtotime($user['created_at']))
                    : 'Not available' ?>
            </div>

            <div class="logout-section">

                <h3>Account Logout</h3>

                <p>Ready to leave CampusRide? Securely log out here.</p>

                <form action="<?= BASE_URL ?>/logout.php" method="POST">

                    <input type="hidden"
                           name="logout_token"
                           value="<?= htmlspecialchars($_SESSION['logout_token']) ?>">

                    <button type="submit" class="logout-btn">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        Logout
                    </button>

                </form>

            </div>

        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
