
<?php
if (!defined('BASE_URL')) {
    $baseDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    define('BASE_URL', rtrim($baseDir, '/'));
}
?>

<style>
    /* CAMPUSRIDE FOOTER */

    .main-footer {
        background: #263321;
        color: #FFFFFF;
        padding: 65px 7% 20px;
        font-family: 'Inter', sans-serif;
    }

    .footer-container {
        display: grid;
        grid-template-columns: 1.5fr 1fr 1fr 1.2fr;
        gap: 45px;
        max-width: 1300px;
        margin: auto;
    }

    .footer-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 25px;
        font-weight: 800;
        margin-bottom: 20px;
        color: #9CB687;
        text-decoration: none;
    }

    .footer-logo {
        width: 43px;
        height: 43px;
        border-radius: 12px;
        background: #7B9268;
        color: #FFFFFF;
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 23px;
    }

    .footer-brand span {
        color: #FFFFFF;
    }

    .footer-description {
        color: #D5DDCF;
        font-size: 14px;
        line-height: 1.9;
        max-width: 300px;
        margin-bottom: 22px;
    }

    .footer-column h3 {
        color: #F2F098;
        font-size: 17px;
        margin-bottom: 23px;
        font-weight: 700;
    }

    .footer-column ul {
        list-style: none;
        padding: 0;
    }

    .footer-column ul li {
        margin-bottom: 15px;
    }

    .footer-column ul li a {
        color: #D5DDCF;
        font-size: 14px;
        text-decoration: none;
        transition: 0.3s;
    }

    .footer-column ul li a:hover {
        color: #F2F098;
        padding-left: 5px;
    }

    /* SOCIAL MEDIA */

    .footer-socials {
        display: flex;
        gap: 12px;
        margin-top: 22px;
    }

    .footer-socials a {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #40513A;
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition: 0.3s;
    }

    .footer-socials a:hover {
        background: #F2F098;
        color: #263321;
        transform: translateY(-4px);
    }

    /* CONTACT INFORMATION */

    .footer-contact-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 18px;
        color: #D5DDCF;
        font-size: 14px;
        line-height: 1.7;
    }

    .footer-contact-icon {
        color: #F2F098;
        font-size: 17px;
        min-width: 20px;
    }

    /* BOTTOM SECTION */

    .footer-bottom {
        max-width: 1300px;
        margin: 50px auto 0;
        padding-top: 22px;
        border-top: 1px solid rgba(255,255,255,0.15);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .footer-bottom p {
        color: #C5CEBE;
        font-size: 13px;
        line-height: 1.7;
    }

    .footer-bottom-links {
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
    }

    .footer-bottom-links a {
        color: #C5CEBE;
        font-size: 13px;
        text-decoration: none;
        transition: 0.3s;
    }

    .footer-bottom-links a:hover {
        color: #F2F098;
    }

    /* DEVELOPERS BUTTON */

    .developers-section {
        text-align: center;
        margin-top: 22px;
    }

    .developers-btn {
        display: inline-block;
        padding: 7px 19px;
        border: 1px solid #9CB687;
        border-radius: 20px;
        color: #D5DDCF;
        font-size: 12px;
        text-decoration: none;
        transition: 0.3s;
    }

    .developers-btn:hover {
        background: #F2F098;
        color: #263321;
        border-color: #F2F098;
        transform: translateY(-2px);
    }

    /* RESPONSIVE FOOTER */

    @media(max-width: 1000px) {
        .footer-container {
            grid-template-columns: repeat(2, 1fr);
            gap: 40px;
        }
    }

    @media(max-width: 600px) {
        .main-footer {
            padding: 45px 6% 20px;
        }

        .footer-container {
            grid-template-columns: 1fr;
            gap: 32px;
        }

        .footer-bottom {
            flex-direction: column;
            align-items: flex-start;
            margin-top: 35px;
        }
    }
</style>

<footer class="main-footer">

    <div class="footer-container">

        <!-- BRAND SECTION -->

        <div class="footer-column">

            <a href="<?= BASE_URL ?>/home.php" class="footer-brand">
                <div class="footer-logo">C</div>
                <div>Campus<span>Ride</span></div>
            </a>

            <p class="footer-description">
                Making campus transportation smarter, safer and easier.
                CampusRide connects students, drivers and campus transport
                services through one convenient platform.
            </p>

            <!-- SOCIAL MEDIA LINKS -->

            <div class="footer-socials">

                <!-- Facebook -->
                <a href="https://share.google/v39J1RZo7nhG3II2e"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Facebook">
                    f
                </a>

                <!-- Instagram -->
                <a href="https://www.instagram.com/aitam_official?avpt=NmkxY3ZrNms1ZDN4"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="Instagram">
                    ig
                </a>

                <!-- LinkedIn -->
                <a href="https://www.linkedin.com/school/aitamofficial/"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="LinkedIn">
                    in
                </a>

                <!-- YouTube -->
                <a href="https://youtube.com/@aitamofficial?si=jUYS0R_pvQzrNseL"
                   target="_blank"
                   rel="noopener noreferrer"
                   aria-label="YouTube">
                    yt
                </a>

            </div>

        </div>


        <!-- QUICK LINKS -->

        <div class="footer-column">

            <h3>Quick Links</h3>

            <ul>
                <li><a href="<?= BASE_URL ?>/home.php">Home</a></li>
                <li><a href="<?= BASE_URL ?>/about.php">About Us</a></li>
                <li><a href="<?= BASE_URL ?>/routes.php">Bus Routes</a></li>
                <li><a href="<?= BASE_URL ?>/vehicles.php">Our Vehicles</a></li>
                <li><a href="<?= BASE_URL ?>/contact.php">Contact Us</a></li>
            </ul>

        </div>


        <!-- OUR SERVICES -->

        <div class="footer-column">

            <h3>Our Services</h3>

            <ul>
                <li><a href="<?= BASE_URL ?>/track.php">Live Bus Tracking</a></li>
                <li><a href="<?= BASE_URL ?>/routes.php">Route Information</a></li>
                <li><a href="<?= BASE_URL ?>/vehicles.php">Vehicle Details</a></li>
                <li><a href="<?= BASE_URL ?>/profile.php">Student Account</a></li>
            </ul>

        </div>


        <!-- CONTACT SECTION -->

        <div class="footer-column">

            <h3>Contact Information</h3>

            <div class="footer-contact-item">
                <span class="footer-contact-icon"></span>
                <span>
                    Campus Transportation Department,<br>
                    Your College Campus
                </span>
            </div>

            <div class="footer-contact-item">
                <span class="footer-contact-icon">✉</span>
                <span>support@campusride.com</span>
            </div>

            <div class="footer-contact-item">
                <span class="footer-contact-icon">☎</span>
                <span>+91 XXXXX XXXXX</span>
            </div>

            <div class="footer-contact-item">
                <span class="footer-contact-icon"></span>
                <span>
                    Monday - Saturday<br>
                    8:00 AM - 6:00 PM
                </span>
            </div>

        </div>

    </div>


    <!-- COPYRIGHT SECTION -->

    <div class="footer-bottom">

        <p>
            &copy; <?= date('Y') ?> CampusRide.
            All Rights Reserved.
        </p>

        <div class="footer-bottom-links">

            <a href="<?= BASE_URL ?>/privacy.php">
                Privacy Policy
            </a>

            <a href="<?= BASE_URL ?>/terms.php">
                Terms &amp; Conditions
            </a>

        </div>

    </div>


    <!-- DEVELOPERS BUTTON -->

    <div class="developers-section">

        <a href="<?= BASE_URL ?>/developers.php"
           class="developers-btn">
            Developers
        </a>

    </div>

</footer>

</body>
</html>
