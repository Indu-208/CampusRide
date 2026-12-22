<?php
$key = getenv('GOOGLE_MAPS_API_KEY');

if ($key) {
    echo "Google Maps API Key configured successfully!";
} else {
    echo "Google Maps API Key not found!";
}
?>