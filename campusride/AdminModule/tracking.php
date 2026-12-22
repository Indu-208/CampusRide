<?php 
$pageTitle = 'Live Fleet Tracking'; 
include __DIR__ . '/adminincludes/adminheader.php'; 
include __DIR__ . '/adminincludes/adminsidebar.php'; 
$mapsApiKey = require __DIR__ . '/../config/maps.php';
?>

<style>
  :root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --light-bg: #FBF9CA;
    --white: #ffffff;
    --text-dark: #263326;
    --text-light: #5c6b58;
    --border: #dce3d1;
  }

  * {
    box-sizing: border-box;
  }

  body {
    margin: 0;
    font-family: 'Inter', sans-serif;
    background: linear-gradient(180deg, rgba(251, 249, 202, 0.35) 0%, #f7f9f2 100%);
    color: var(--text-dark);
  }

  .main-content {
    margin-left: 260px;
    padding: 105px 30px 30px;
    min-height: 100vh;
  }

  /* Page Header */
  .page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 25px;
  }

  .page-header h2 {
    font-family: 'Poppins', sans-serif;
    font-size: 25px;
    margin: 0 0 6px;
    color: var(--text-dark);
  }

  .page-header p {
    color: var(--text-light);
    margin: 0;
    font-size: 14px;
  }

  .live-indicator {
    background: var(--light-bg);
    border: 1px solid var(--secondary);
    padding: 10px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 8px;
  }

  .pulse-dot {
    width: 10px;
    height: 10px;
    background: var(--primary);
    border-radius: 50%;
    animation: pulse 1.6s infinite;
  }

  @keyframes pulse {
    0% { box-shadow: 0 0 0 0 rgba(123, 146, 104, 0.7); }
    70% { box-shadow: 0 0 0 8px rgba(123, 146, 104, 0); }
    100% { box-shadow: 0 0 0 0 rgba(123, 146, 104, 0); }
  }

  /* Stats Grid */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 25px;
  }

  .stat-card {
    background: var(--white);
    padding: 20px;
    border-radius: 13px;
    border: 1px solid var(--border);
    border-top: 4px solid var(--secondary);
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: 0.3s;
  }

  .stat-card:hover {
    transform: translateY(-3px);
    border-top-color: var(--primary);
    box-shadow: 0 8px 20px rgba(123, 146, 104, 0.14);
  }

  .stat-info p {
    color: var(--text-light);
    font-size: 13px;
    margin: 0 0 8px;
  }

  .stat-info h3 {
    font-size: 26px;
    margin: 0;
    font-family: 'Poppins', sans-serif;
  }

  .stat-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    background: var(--light-bg);
    border: 1px solid var(--accent);
    color: var(--primary);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 19px;
  }

  /* Tracking Layout */
  .tracking-grid {
    display: grid;
    grid-template-columns: 360px 1fr;
    gap: 22px;
    align-items: stretch;
  }

  /* Vehicle Sidebar List */
  .fleet-panel {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 18px;
    display: flex;
    flex-direction: column;
    max-height: 600px;
  }

  .panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
  }

  .panel-header h3 {
    font-family: 'Poppins', sans-serif;
    font-size: 16px;
    margin: 0;
  }

  .search-input {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    margin-bottom: 14px;
    outline: none;
  }

  .search-input:focus {
    border-color: var(--primary);
    background: rgba(251, 249, 202, 0.2);
  }

  .vehicle-list {
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding-right: 4px;
  }

  .vehicle-item {
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: 13px;
    cursor: pointer;
    transition: 0.2s;
    background: var(--white);
  }

  .vehicle-item:hover,
  .vehicle-item.active {
    border-color: var(--primary);
    background: var(--light-bg);
  }

  .v-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
  }

  .v-title {
    font-weight: 700;
    font-size: 14px;
  }

  .badge {
    padding: 4px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 600;
  }

  .badge-moving {
    background: rgba(156, 182, 135, 0.3);
    color: #3f5732;
    border: 1px solid var(--secondary);
  }

  .badge-idle {
    background: var(--accent);
    color: var(--text-dark);
    border: 1px solid #dcd870;
  }

  .v-meta {
    font-size: 12px;
    color: var(--text-light);
    display: flex;
    flex-direction: column;
    gap: 4px;
  }

  /* Map Container */
  .map-panel {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 13px;
    padding: 18px;
    display: flex;
    flex-direction: column;
  }

  .map-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 14px;
  }

  .telemetry-strip {
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
    font-size: 12px;
    background: var(--light-bg);
    border: 1px solid var(--border);
    padding: 8px 14px;
    border-radius: 8px;
  }

  .telemetry-strip span strong {
    color: var(--primary);
  }

  .btn-reset {
    background: var(--primary);
    color: var(--white);
    border: none;
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  .btn-reset:hover {
    background: #687d56;
  }

  #fleetMap {
    width: 100%;
    height: 510px;
    border-radius: 10px;
    border: 1px solid var(--border);
    z-index: 1;
  }

  .map-api-warning {
    margin: 12px 0 0;
    padding: 12px 14px;
    border-left: 4px solid var(--primary);
    border-radius: 7px;
    color: var(--text-dark);
    background: var(--light-bg);
    font-size: 13px;
    line-height: 1.5;
  }

  @media (max-width: 1100px) {
    .stats-grid { grid-template-columns: repeat(2, 1fr); }
    .tracking-grid { grid-template-columns: 1fr; }
    .fleet-panel { max-height: 320px; }
  }

  @media (max-width: 768px) {
    .main-content { margin-left: 0; padding: 95px 18px 25px; }
  }

  @media (max-width: 480px) {
    .stats-grid { grid-template-columns: 1fr; }
  }
</style>

<main class="main-content">
  <!-- Header -->
  <section class="page-header">
    <div>
      <h2>Live Fleet Tracking</h2>
      <p>Live locations for active trips. Updates refresh every five seconds.</p>
    </div>
    <div class="live-indicator">
      <span class="pulse-dot"></span>
      <span id="trackingFeedStatus">Connecting to live tracking…</span>
    </div>
  </section>

  <!-- Telemetry Stats -->
  <section class="stats-grid">
    <div class="stat-card">
      <div class="stat-info">
        <p>Vehicles Online</p>
        <h3 id="statOnline">0</h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-satellite-dish"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Moving Now</p>
        <h3 id="statMoving">0</h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-bus"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Idle / At Stop</p>
        <h3 id="statIdle">0</h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-circle-pause"></i>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-info">
        <p>Avg. Fleet Speed</p>
        <h3 id="statAverageSpeed">Unavailable</h3>
      </div>
      <div class="stat-icon">
        <i class="fa-solid fa-gauge-high"></i>
      </div>
    </div>
  </section>

  <!-- Map & Vehicle List -->
  <section class="tracking-grid">
    <!-- Left Sidebar -->
    <div class="fleet-panel">
      <div class="panel-header">
        <h3>Today’s Trips</h3>
      </div>
      <input type="text" id="vehicleFilter" class="search-input" placeholder="Filter by bus, plate, or driver..." onkeyup="filterVehicles()">

      <div class="vehicle-list" id="vehicleList" aria-live="polite">
        <p>Loading trip information…</p>
      </div>
    </div>

    <!-- Right Map Area -->
    <div class="map-panel">
      <div class="map-toolbar">
        <div class="telemetry-strip" id="telemetryStrip">
          <span><strong>Selected:</strong> No trip</span>
          <span><strong>Status:</strong> Waiting for trip data</span>
        </div>
        <button class="btn-reset" onclick="resetMapView()">
          <i class="fa-solid fa-expand"></i> Reset View
        </button>
      </div>

      <div id="fleetMap"></div>
      <p id="mapNotice" class="map-api-warning" role="status" hidden></p>
    </div>
  </section>
</main>

<script>
  let vehicles = [];
  let selectedTripId = null;
  let fleetMap = null;
  let infoWindow = null;
  let firstLiveLocationCentered = false;
  let refreshInProgress = false;
  const markers = new Map();
  const cards = new Map();

  function locationStatusText(status) {
    const labels = {
      live: 'Live',
      waiting_driver: 'Waiting for admin',
      waiting_gps: 'Waiting for driver GPS',
      stale: 'Location outdated',
      completed: 'Trip completed'
    };
    return labels[status] || 'Location unavailable';
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, character => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#39;'
    })[character]);
  }

  function setMapNotice(message) {
    const notice = document.getElementById('mapNotice');
    notice.textContent = message;
    notice.hidden = !message;
  }

  function makeCard(vehicle) {
    const item = document.createElement('div');
    item.className = 'vehicle-item';
    item.tabIndex = 0;
    item.setAttribute('role', 'button');
    item.dataset.tripId = String(vehicle.trip_id);
    item.addEventListener('click', () => focusVehicle(vehicle.trip_id));
    item.addEventListener('keydown', event => {
      if (event.key === 'Enter' || event.key === ' ') {
        event.preventDefault();
        focusVehicle(vehicle.trip_id);
      }
    });

    const top = document.createElement('div');
    top.className = 'v-top';
    const title = document.createElement('span');
    title.className = 'v-title';
    const badge = document.createElement('span');
    badge.className = 'badge';
    top.append(title, badge);

    const meta = document.createElement('div');
    meta.className = 'v-meta';
    const driver = document.createElement('span');
    const route = document.createElement('span');
    const update = document.createElement('span');
    meta.append(driver, route, update);
    item.append(top, meta);
    return { item, title, badge, driver, route, update };
  }

  function renderVehicles() {
    const list = document.getElementById('vehicleList');
    const present = new Set();
    for (const vehicle of vehicles) {
      const id = String(vehicle.trip_id);
      present.add(id);
      let card = cards.get(id);
      if (!card) {
        card = makeCard(vehicle);
        cards.set(id, card);
        list.appendChild(card.item);
      }

      card.title.textContent = `${vehicle.vehicle_name} (${vehicle.vehicle_number})`;
      card.badge.textContent = locationStatusText(vehicle.location_status);
      card.badge.classList.toggle('badge-moving', vehicle.location_status === 'live' && Number(vehicle.speed) > 1);
      card.badge.classList.toggle('badge-idle', vehicle.location_status !== 'live' || Number(vehicle.speed) <= 1);
      card.driver.textContent = `Driver: ${vehicle.driver_name}`;
      card.route.textContent = `Route: ${vehicle.route_name}`;
      card.update.textContent = vehicle.recorded_at
        ? `Last update: ${vehicle.recorded_at}`
        : locationStatusText(vehicle.location_status);
      card.item.classList.toggle('active', Number(vehicle.trip_id) === Number(selectedTripId));
    }

    for (const [id, card] of cards) {
      if (!present.has(id)) {
        card.item.remove();
        cards.delete(id);
      }
    }

    if (vehicles.length === 0) {
      list.replaceChildren();
      cards.clear();
      const message = document.createElement('p');
      message.textContent = 'No trips have been dispatched today.';
      list.appendChild(message);
    }
  }

  function updateTelemetry() {
    const selected = vehicles.find(vehicle =>
      Number(vehicle.trip_id) === Number(selectedTripId)
    );
    const strip = document.getElementById('telemetryStrip');
    strip.replaceChildren();
    const values = selected
      ? [
          ['Vehicle', `${selected.vehicle_name} (${selected.vehicle_number})`],
          ['Driver', selected.driver_name],
          ['Route', selected.route_name],
          ['Status', locationStatusText(selected.location_status)],
          ['Speed', selected.speed === null ? 'Unavailable' : `${selected.speed} km/h`],
          ['Updated', selected.recorded_at || 'Unavailable']
        ]
      : [['Selected', 'All trips'], ['Status', 'Waiting for trip data']];

    for (const [label, value] of values) {
      const span = document.createElement('span');
      const strong = document.createElement('strong');
      strong.textContent = `${label}: `;
      span.append(strong, document.createTextNode(value));
      strip.appendChild(span);
    }
  }

  function showVehicleInfo(vehicle, marker) {
    const content = `<strong>${escapeHtml(vehicle.vehicle_name)} (${escapeHtml(vehicle.vehicle_number)})</strong><br>` +
      `Driver: ${escapeHtml(vehicle.driver_name)}<br>` +
      `Route: ${escapeHtml(vehicle.route_name)}<br>` +
      `Status: ${escapeHtml(locationStatusText(vehicle.location_status))}<br>` +
      `Speed: ${vehicle.speed === null ? 'Unavailable' : `${escapeHtml(vehicle.speed)} km/h`}`;
    infoWindow.setContent(content);
    infoWindow.open({ map: fleetMap, anchor: marker });
  }

  function updateMarkers() {
    if (!fleetMap) return;
    const liveIds = new Set();
    for (const vehicle of vehicles) {
      const id = String(vehicle.trip_id);
      const lat = Number(vehicle.latitude);
      const lng = Number(vehicle.longitude);
      if (
        vehicle.location_status !== 'live' ||
        !Number.isFinite(lat) ||
        !Number.isFinite(lng)
      ) continue;

      liveIds.add(id);
      let marker = markers.get(id);
      const position = { lat, lng };
      const selected = Number(vehicle.trip_id) === Number(selectedTripId);
      const icon = {
        path: google.maps.SymbolPath.CIRCLE,
        fillColor: selected ? '#7B9268' : '#477FA5',
        fillOpacity: 1,
        strokeColor: '#FFFFFF',
        strokeWeight: 3,
        scale: 10
      };

      if (!marker) {
        marker = new google.maps.Marker({
          map: fleetMap,
          position,
          title: `${vehicle.vehicle_name} (${vehicle.vehicle_number})`,
          icon
        });
        marker.addListener('click', () => {
          const current = vehicles.find(item => String(item.trip_id) === id);
          if (!current) return;
          selectedTripId = Number(current.trip_id);
          renderVehicles();
          updateTelemetry();
          showVehicleInfo(current, marker);
        });
        markers.set(id, marker);
      } else {
        marker.setPosition(position);
        marker.setIcon(icon);
      }

      if (!firstLiveLocationCentered) {
        fleetMap.setCenter(position);
        fleetMap.setZoom(14);
        firstLiveLocationCentered = true;
      }
    }

    for (const [id, marker] of markers) {
      if (!liveIds.has(id)) {
        marker.setMap(null);
        markers.delete(id);
        infoWindow.close();
      }
    }
  }

  function focusVehicle(id) {
    selectedTripId = Number(id);
    renderVehicles();
    updateTelemetry();
    const marker = markers.get(String(id));
    if (!marker || !fleetMap) return;
    const vehicle = vehicles.find(item => Number(item.trip_id) === Number(id));
    if (!vehicle || vehicle.location_status !== 'live') return;
    fleetMap.panTo(marker.getPosition());
    fleetMap.setZoom(16);
    showVehicleInfo(vehicle, marker);
  }

  function resetMapView() {
    selectedTripId = null;
    renderVehicles();
    updateTelemetry();
    if (!fleetMap || markers.size === 0) return;
    if (markers.size === 1) {
      const marker = markers.values().next().value;
      fleetMap.panTo(marker.getPosition());
      fleetMap.setZoom(14);
      return;
    }
    const bounds = new google.maps.LatLngBounds();
    for (const marker of markers.values()) bounds.extend(marker.getPosition());
    fleetMap.fitBounds(bounds);
  }

  function filterVehicles() {
    const query = document.getElementById('vehicleFilter').value.toLowerCase();
    for (const card of cards.values()) {
      card.item.style.display = card.item.innerText.toLowerCase().includes(query) ? '' : 'none';
    }
  }

  async function refreshVehicles() {
    if (refreshInProgress) return;
    refreshInProgress = true;
    try {
      const response = await fetch('../live_locations.php', {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { Accept: 'application/json' }
      });
      if (response.status === 401) {
        window.location.href = 'adminlogin.php';
        return;
      }
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || 'Live tracking could not be refreshed.');
      }

      vehicles = result.locations;
      if (!vehicles.some(vehicle => Number(vehicle.trip_id) === Number(selectedTripId))) {
        selectedTripId = vehicles.length ? Number(vehicles[0].trip_id) : null;
      }

      const active = vehicles.filter(vehicle => vehicle.trip_status === 'ongoing');
      const live = active.filter(vehicle => vehicle.location_status === 'live');
      const moving = live.filter(vehicle => Number(vehicle.speed) > 1);
      const idle = live.length - moving.length;
      const speeds = live
        .map(vehicle => Number(vehicle.speed))
        .filter(speed => Number.isFinite(speed) && speed >= 0);
      const average = speeds.length
        ? `${(speeds.reduce((sum, speed) => sum + speed, 0) / speeds.length).toFixed(1)} km/h`
        : 'Unavailable';

      document.getElementById('statOnline').textContent = String(active.length);
      document.getElementById('statMoving').textContent = String(moving.length);
      document.getElementById('statIdle').textContent = String(idle);
      document.getElementById('statAverageSpeed').textContent = average;
      document.getElementById('trackingFeedStatus').textContent = live.length
        ? `${live.length} live location${live.length === 1 ? '' : 's'} · refreshed every 5 seconds`
        : (active.length ? 'Waiting for driver GPS' : 'Waiting for an active trip');

      renderVehicles();
      updateTelemetry();
      updateMarkers();
      filterVehicles();
    } catch (error) {
      vehicles = vehicles.map(vehicle => vehicle.location_status === 'live'
        ? { ...vehicle, location_status: 'stale', latitude: null, longitude: null, speed: null }
        : vehicle);
      renderVehicles();
      updateTelemetry();
      updateMarkers();
      document.getElementById('trackingFeedStatus').textContent =
        error.message || 'Live tracking could not be refreshed.';
    } finally {
      refreshInProgress = false;
    }
  }

  window.focusVehicle = focusVehicle;
  window.resetMapView = resetMapView;
  window.filterVehicles = filterVehicles;
  window.initAdminCampusMap = function () {
    fleetMap = new google.maps.Map(document.getElementById('fleetMap'), {
      center: { lat: 20.5937, lng: 78.9629 },
      zoom: 5,
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: true
    });
    infoWindow = new google.maps.InfoWindow();
    updateMarkers();
  };
  window.gm_authFailure = function () {
    setMapNotice('Google Maps could not authenticate this key. Check API enablement and website restrictions.');
  };

  <?php if ($mapsApiKey === ''): ?>
  setMapNotice('Google Maps is not configured. Set GOOGLE_MAPS_API_KEY in the Apache environment and reload this page.');
  <?php else: ?>
  const mapsScript = document.createElement('script');
  mapsScript.async = true;
  mapsScript.defer = true;
  mapsScript.src = 'https://maps.googleapis.com/maps/api/js?key=' +
    encodeURIComponent(<?php echo json_encode($mapsApiKey, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>) +
    '&callback=initAdminCampusMap';
  mapsScript.onerror = () => setMapNotice('Google Maps failed to load. Check the API key and network connection.');
  document.head.appendChild(mapsScript);
  <?php endif; ?>

  refreshVehicles();
  window.setInterval(refreshVehicles, 5000);
</script>