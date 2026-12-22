
<?php
$pageTitle = "Contact Us | CampusRide";
require_once __DIR__ . '/includes/header.php';

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        $subject === "" || $message === "") {
        $error = "Please fill in all required fields with valid information.";
    } else {
        try {
            require_once __DIR__ . '/config/database.php';
            $stmt = $pdo->prepare(
                "INSERT INTO contact_messages
                 (name, email, phone, subject, message, status)
                 VALUES (?, ?, ?, ?, ?, 'new')"
            );
            $stmt->execute([
                $name,
                $email,
                trim($phone) !== '' ? trim($phone) : null,
                $subject,
                $message
            ]);
            $success = "Thank you, " . $name . "! Your message was saved successfully.";
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = "Unable to save your message. Please try again.";
        }
    }
}
?>

<style>
:root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --background: #FBF9CA;
    --dark: #263322;
    --white: #ffffff;
}

.contact-hero {
    background: linear-gradient(120deg, #7B9268, #9CB687);
    padding: 75px 20px;
    text-align: center;
    color: white;
}

.contact-hero h1 {
    font-size: 42px;
    margin-bottom: 12px;
}

.contact-hero p {
    font-size: 16px;
    max-width: 650px;
    margin: auto;
    line-height: 1.7;
}

.contact-container {
    background: var(--background);
    padding: 65px 7%;
}

.contact-grid {
    display: grid;
    grid-template-columns: 0.9fr 1.1fr;
    gap: 35px;
    max-width: 1150px;
    margin: auto;
}

.contact-info,
.contact-form {
    background: white;
    border-radius: 18px;
    padding: 35px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.07);
}

.contact-info h2,
.contact-form h2 {
    color: var(--dark);
    font-size: 25px;
    margin-bottom: 15px;
}

.contact-info > p {
    color: #66705f;
    line-height: 1.7;
    margin-bottom: 25px;
}

.info-item {
    display: flex;
    align-items: flex-start;
    gap: 15px;
    margin: 25px 0;
}

.info-icon {
    width: 45px;
    height: 45px;
    background: var(--accent);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 21px;
    flex-shrink: 0;
}

.info-item h4 {
    color: var(--dark);
    margin-bottom: 5px;
}

.info-item p {
    color: #687361;
    font-size: 14px;
    line-height: 1.6;
}

.contact-form p {
    color: #687361;
    margin-bottom: 25px;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    font-weight: 600;
    color: var(--dark);
    margin-bottom: 8px;
    font-size: 14px;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #dce3d5;
    border-radius: 9px;
    outline: none;
    font-family: inherit;
    font-size: 14px;
    background: #fff;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(123,146,104,0.12);
}

.form-group textarea {
    height: 130px;
    resize: vertical;
}

.submit-btn {
    width: 100%;
    padding: 14px;
    background: var(--primary);
    color: white;
    border: none;
    border-radius: 9px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}

.submit-btn:hover {
    background: #627a51;
    transform: translateY(-2px);
}

.alert {
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
}

.alert-success {
    background: #e7f5df;
    color: #315d27;
}

.alert-error {
    background: #ffe8e8;
    color: #a12b2b;
}

.faq-section {
    padding: 65px 7%;
    background: white;
}

.faq-section h2 {
    text-align: center;
    color: var(--dark);
    font-size: 30px;
    margin-bottom: 35px;
}

.faq-grid {
    max-width: 900px;
    margin: auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.faq-card {
    background: var(--background);
    padding: 23px;
    border-radius: 12px;
}

.faq-card h3 {
    color: var(--dark);
    font-size: 17px;
    margin-bottom: 10px;
}

.faq-card p {
    color: #66705f;
    font-size: 14px;
    line-height: 1.7;
}

.contact-bottom {
    background: var(--accent);
    padding: 45px 20px;
    text-align: center;
}

.contact-bottom h2 {
    color: var(--dark);
    margin-bottom: 12px;
}

.contact-bottom p {
    color: #58634e;
    margin-bottom: 20px;
}

.contact-bottom a {
    display: inline-block;
    background: var(--primary);
    color: white;
    text-decoration: none;
    padding: 13px 25px;
    border-radius: 8px;
    font-weight: 600;
}

@media(max-width: 800px) {
    .contact-grid {
        grid-template-columns: 1fr;
    }

    .contact-hero h1 {
        font-size: 32px;
    }
}

@media(max-width: 550px) {
    .form-row,
    .faq-grid {
        grid-template-columns: 1fr;
    }

    .contact-info,
    .contact-form {
        padding: 23px;
    }

    .contact-container {
        padding: 40px 5%;
    }
}
</style>

<section class="contact-hero">
    <h1>Contact Us</h1>
    <p>
        Have questions about CampusRide? Need assistance with routes,
        or transportation information? We are here to help you.
    </p>
</section>

<section class="contact-container">
    <div class="contact-grid">

        <div class="contact-info">
            <h2>Get in Touch</h2>
            <p>
                We value your feedback and questions. Contact the CampusRide
                support team for help with your campus transportation.
            </p>

            <div class="info-item">
                <div class="info-icon">📍</div>
                <div>
                    <h4>Our Location</h4>
                    <p>CampusRide, College Campus,<br>Tekkali, Andhra Pradesh, India</p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon">📧</div>
                <div>
                    <h4>Email Address</h4>
                    <p>support@campusride.com</p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon">📞</div>
                <div>
                    <h4>Phone Number</h4>
                    <p>+91 98765 43210</p>
                </div>
            </div>

            <div class="info-item">
                <div class="info-icon">🕒</div>
                <div>
                    <h4>Support Hours</h4>
                    <p>Monday – Saturday<br>9:00 AM – 5:00 PM</p>
                </div>
            </div>
        </div>

        <div class="contact-form">
            <h2>Send Us a Message</h2>
            <p>Fill out the form below and tell us how we can help.</p>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="contact.php">
                <div class="form-row">
                    <div class="form-group">
                        <label>Your Name *</label>
                        <input type="text" name="name" placeholder="Enter your name"
                               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
                               required>
                    </div>

                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" placeholder="Enter your email"
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                               required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" placeholder="Enter phone number"
                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Subject *</label>
                        <select name="subject" required>
                            <option value="">Select a subject</option>
                            <option value="Route Information">Route Information</option>
                            <option value="Vehicle Information">Vehicle Information</option>
                            <option value="Tracking Issue">Tracking Issue</option>
                            <option value="Technical Support">Technical Support</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Your Message *</label>
                    <textarea name="message" placeholder="Write your message here..."
                              required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="submit-btn">
                    Send Message →
                </button>
            </form>
        </div>

    </div>
</section>

<section class="faq-section">
    <h2>Frequently Asked Questions</h2>

    <div class="faq-grid">
        <div class="faq-card">
            <h3>Can I track my bus?</h3>
            <p>Visit the Track Bus page to view recorded vehicle location data.</p>
        </div>

        <div class="faq-card">
            <h3>How can I check available routes?</h3>
            <p>Open the Routes page to explore the database routes and their
               stops, estimated travel times, and distances.</p>
        </div>

    </div>
</section>

<section class="contact-bottom">
    <h2>Travel Smarter with CampusRide</h2>
    <p>Your campus journey starts with a better transportation experience.</p>
    <a href="routes.php">Explore Routes</a>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
