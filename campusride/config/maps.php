<?php
$mapsApiKey = getenv('GOOGLE_MAPS_API_KEY');

return is_string($mapsApiKey) ? trim($mapsApiKey) : '';