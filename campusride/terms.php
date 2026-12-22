
<?php
// CampusRide Terms & Conditions Page
$pageTitle = "Terms & Conditions | CampusRide";
$lastUpdated = "December 2026";
require_once __DIR__ . '/includes/header.php';
?>

<style>
    .terms-page {
        background: var(--background);
        padding: 40px 6% 56px;
    }

    .terms-hero,
    .terms-container {
        max-width: 1000px;
        margin: 0 auto;
    }

    .terms-hero {
        padding: 28px 20px;
        text-align: center;
    }

    .terms-hero h1 {
        margin-bottom: 10px;
        color: var(--dark);
    }

    .terms-intro,
    .terms-card,
    .terms-contact-box {
        margin-bottom: 16px;
        padding: 22px;
        border: 1px solid var(--border);
        border-radius: 12px;
        background: var(--white);
    }

    .terms-intro p,
    .terms-card p,
    .terms-card li,
    .terms-contact-box p {
        color: var(--text);
        line-height: 1.7;
    }

    .terms-intro p,
    .terms-card p {
        margin-bottom: 10px;
    }

    .terms-card h2,
    .terms-contact-box h2 {
        margin-bottom: 12px;
        color: var(--dark);
    }

    .terms-card ul {
        padding-left: 22px;
    }

    .terms-card li {
        margin-bottom: 8px;
    }

    .terms-updated {
        display: block;
        color: var(--text);
        font-size: 13px;
    }

    @media (max-width: 600px) {
        .terms-page {
            padding: 28px 5% 40px;
        }

        .terms-intro,
        .terms-card,
        .terms-contact-box {
            padding: 18px;
        }
    }
</style>

<div class="terms-page" id="top">

    <section class="terms-hero">
        <div class="icon">&#128220;</div>

        <h1>Terms & Conditions</h1>

        <p>
            Please read our terms carefully before using CampusRide.
        </p>
    </section>

    <main class="terms-container">

        <div class="terms-intro">
            <p>
                Welcome to <strong>CampusRide</strong>. CampusRide is a
                college transportation management platform designed to
                make student transportation easier, safer and more organized.
            </p>

            <p>
                These Terms and Conditions describe the responsibilities
                and guidelines applicable to students, drivers and
                administrators using our platform.
            </p>

            <span class="terms-updated">
                Last Updated: <?php echo htmlspecialchars($lastUpdated); ?>
            </span>
        </div>

        <?php
        $terms = [
            "Acceptance of Terms" => [
                "By accessing or using CampusRide, you agree to follow these Terms and Conditions. These terms apply to all registered users, including students, drivers and administrators."
            ],

            "User Responsibilities" => [
                "Provide accurate registration information.",
                "Maintain the confidentiality of their passwords.",
                "Use CampusRide only for authorized purposes.",
                "Not share their accounts with unauthorized persons.",
                "Follow college transportation rules.",
                "Report suspicious activities to the administrator."
            ],

            "Transportation and Booking Rules" => [
                "Students must check available routes before booking.",
                "Bookings depend on vehicle availability and capacity.",
                "Students must follow their assigned routes and schedules.",
                "Passengers must board and leave vehicles at authorized stops.",
                "Booking cancellations must follow applicable college policies.",
                "Students must follow transportation instructions."
            ],

            "Driver Responsibilities" => [
                "Drivers must provide accurate personal information.",
                "Drivers must maintain valid driving documentation.",
                "Drivers must follow assigned routes and schedules.",
                "Drivers must maintain vehicle safety.",
                "Drivers must report vehicle problems and delays.",
                "Drivers must behave respectfully with passengers."
            ],

            "GPS Tracking and Location Services" => [
                "CampusRide may provide GPS-based vehicle tracking to help students understand vehicle locations and transportation status.",
                "Location information depends on GPS and internet connectivity.",
                "Tracking information may sometimes be delayed.",
                "Simulated GPS information may be used during demonstrations.",
                "Users should verify important travel information through authorized college channels."
            ],

            "Privacy and Data Protection" => [
                "CampusRide may collect user information required to provide transportation services.",
                "Personal information must be handled responsibly.",
                "Users must not access another user's private information.",
                "Login credentials must not be shared.",
                "Information must only be accessed for authorized purposes.",
                "Data handling is subject to the applicable Privacy Policy."
            ],

            "Administrator Responsibilities" => [
                "Manage student and driver accounts.",
                "Add, update and manage vehicle information.",
                "Manage transportation routes and schedules.",
                "Monitor booking and transportation records.",
                "Protect administrative account credentials.",
                "Perform administrative operations only when authorized."
            ],

            "Prohibited Activities" => [
                "Provide false or misleading information.",
                "Attempt unauthorized access to the platform.",
                "Manipulate booking or tracking records.",
                "Misuse another user's account.",
                "Upload malicious files or harmful software.",
                "Disrupt the normal operation of CampusRide."
            ],

            "Service Availability" => [
                "CampusRide services may occasionally be unavailable due to maintenance, technical issues, internet connectivity or other circumstances.",
                "Route information, booking details and tracking information should be verified through authorized college transportation channels when necessary."
            ],

            "Changes to Terms" => [
                "CampusRide may update these Terms and Conditions whenever necessary. Updated terms will be published on this page with the revised date."
            ],

            "Applicable Laws" => [
                "These terms are subject to applicable laws and regulations in India and relevant institutional transportation policies."
            ],

            "Contact and Support" => [
                "For questions, complaints or assistance regarding these Terms and Conditions, users can contact the authorized CampusRide administration team."
            ]
        ];

        $number = 1;

        foreach ($terms as $heading => $items):
        ?>

        <section class="terms-card">

            <h2>
                <?php echo $number . ". " . htmlspecialchars($heading); ?>
            </h2>

            <?php if ($number == 1 || $number == 5 || $number == 6 || $number == 9 || $number == 10 || $number == 11 || $number == 12): ?>

                <?php foreach ($items as $item): ?>
                    <p><?php echo htmlspecialchars($item); ?></p>
                <?php endforeach; ?>

            <?php else: ?>

                <?php if ($number == 2): ?>
                    <p>All users are expected to:</p>
                <?php elseif ($number == 8): ?>
                    <p>Users must not:</p>
                <?php endif; ?>

                <ul>
                    <?php foreach ($items as $item): ?>
                        <li><?php echo htmlspecialchars($item); ?></li>
                    <?php endforeach; ?>
                </ul>

            <?php endif; ?>

        </section>

        <?php
            $number++;
        endforeach;
        ?>

        <div class="terms-contact-box">
            <h2>Thank You for Choosing CampusRide!</h2>

            <p>
                Together, let's make college transportation
                convenient, organized and reliable.
            </p>
        </div>

    </main>
</div>


