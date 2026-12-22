<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

?>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="driver.css">

<?php
include __DIR__ . '/driversidebar.php';
?>