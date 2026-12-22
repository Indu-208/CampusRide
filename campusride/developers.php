
<?php

$developers = [
    [
        'name' => 'Vakada Poojitha',
        'roll' => '24A51A42C6',
        'branch' => 'CSE (AI & ML)',
        'linkedin' => 'https://www.linkedin.com/in/poojitha-vakada-56651137a/',
        'photo' => 'developer1'
    ],
    [
        'name' => 'Bongu Divya',
        'roll' => '24A51A4283',
        'branch' => 'CSE (AI & ML)',
        'linkedin' => 'https://www.linkedin.com/in/divya-bongu-23238a422/2/',
        'photo' => 'developer2'
    ],
    [
        'name' => 'Bai Jyothsna',
        'roll' => '24A51A4274',
        'branch' => 'CSE (AI & ML)',
        'linkedin' => 'https://www.linkedin.com/in/jyothsna-bai-48500b34a/',
        'photo' => 'developer3'
    ],
    [
        'name' => 'Kondri Indumathi',
        'roll' => '25A55A4208',
        'branch' => 'CSE (AI & ML)',
        'linkedin' => 'https://www.linkedin.com/in/indumathi-kondri-b35413363/',
        'photo' => 'developer4'
    ]
];

function getPhoto($photoName) {
    foreach (['jpg', 'png', 'webp'] as $extension) {
        $path = __DIR__ . '/uploads/' . $photoName . '.' . $extension;

        if (file_exists($path)) {
            return 'uploads/' . $photoName . '.' . $extension;
        }
    }

    return null;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Our Developers | Campus Ride</title>

    <link rel="stylesheet" href="developers.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body>

<!-- HEADER -->

<header class="topbar">

    <div class="brand">
        <i class="fa-solid fa-bus-simple"></i>
        Campus Ride
    </div>

    <a href="/Campus_Ride/index.php" class="back-home">
        <i class="fa-solid fa-arrow-left"></i>
        Back to Home
    </a>

</header>


<!-- MAIN CONTENT -->

<main class="container">

    <section class="intro">

        <span class="tag">MEET OUR TEAM</span>

        <h1>Our Developers</h1>

        <p>
            Meet the passionate team behind Campus Ride.
            Connect with our developers through LinkedIn.
        </p>

    </section>


    <!-- DEVELOPER CARDS -->

    <section class="developer-grid">

        <?php foreach ($developers as $i => $member): ?>

            <?php $photo = getPhoto($member['photo']); ?>

            <div class="developer-card">

                <div class="photo-area">

                    <?php if ($photo): ?>

                        <img
                            src="<?= htmlspecialchars($photo) ?>?v=<?= filemtime(__DIR__ . '/' . $photo) ?>"
                            alt="<?= htmlspecialchars($member['name']) ?>"
                        >

                    <?php else: ?>

                        <div class="placeholder">
                            <i class="fa-solid fa-user"></i>
                        </div>

                    <?php endif; ?>


                    <!-- PHOTO UPLOAD -->

                    <form action="upload.php"
                          method="POST"
                          enctype="multipart/form-data"
                          class="photo-upload">

                        <input type="hidden"
                               name="slot"
                               value="<?= $i ?>">

                        <label for="photo<?= $i ?>"
                               title="Change developer photo">

                            <i class="fa-solid fa-camera"></i>

                        </label>

                        <input
                            type="file"
                            id="photo<?= $i ?>"
                            name="photo"
                            accept="image/jpeg,image/png,image/webp"
                            onchange="this.form.submit()"
                            required
                        >

                    </form>

                </div>


                <!-- DEVELOPER DETAILS -->

                <div class="member-details">

                    <span class="member-number">
                        DEVELOPER 0<?= $i + 1 ?>
                    </span>

                    <h2>
                        <?= htmlspecialchars($member['name']) ?>
                    </h2>

                    <p>
                        <i class="fa-solid fa-id-card"></i>
                        <?= htmlspecialchars($member['roll']) ?>
                    </p>

                    <p>
                        <i class="fa-solid fa-graduation-cap"></i>
                        <?= htmlspecialchars($member['branch']) ?>
                    </p>

                    <a
                        href="<?= htmlspecialchars($member['linkedin']) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="linkedin-button"
                    >
                        <i class="fa-brands fa-linkedin"></i>
                        LinkedIn Profile
                    </a>

                </div>

            </div>

        <?php endforeach; ?>

    </section>


    <!-- FOOTER -->

    <footer class="footer">

        <p>
            © <?= date('Y') ?> Campus Ride.
            All Rights Reserved.
        </p>

        <p>Designed and Developed by Our Team</p>

    </footer>

</main>

</body>
</html>
