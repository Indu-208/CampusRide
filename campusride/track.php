
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allow logged-in students to access the tracking page.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = "Track Your Bus | CampusRide";
$mapsApiKey = require __DIR__ . '/config/maps.php';

require_once __DIR__ . '/includes/header.php';
?>

<style>
:root {
    --primary: #7B9268;
    --secondary: #9CB687;
    --accent: #F2F098;
    --background: #FBF9CA;
    --dark: #263522;
    --white: #ffffff;
    --muted: #687461;
}

* {
    box-sizing: border-box;
}

#campusMap {
    position: relative;
}

.bus-item {
    width: 100%;
    font: inherit;
    text-align: left;
    color: inherit;
    background: #ffffff;
}

.map-api-warning {
    margin: 12px 0 0;
    padding: 12px 14px;
    border-left: 4px solid var(--primary);
    border-radius: 7px;
    color: var(--dark);
    background: #f0f4e9;
    font-size: 13px;
    line-height: 1.5;
}

.track-page {
    font-family: Arial, sans-serif;
    background: var(--background);
    color: var(--dark);
    min-height: 100vh;
}

/* HERO */
.track-hero {
    padding: 75px 20px;
    min-height: 300px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: white;
    background:
        linear-gradient(rgba(35,53,32,.78), rgba(35,53,32,.78)),
        url('https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=1600&q=85');
    background-position: center;
    background-size: cover;
}

.track-hero h1 {
    font-size: clamp(35px, 5vw, 50px);
    margin-bottom: 15px;
}

.track-hero p {
    max-width: 650px;
    margin: auto;
    line-height: 1.8;
}

/* CONTAINER */
.track-container {
    width: min(1200px, 94%);
    margin: auto;
}

.track-section {
    padding: 55px 0;
}

/* TRACK STATUS */
.track-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.track-topbar h2 {
    font-size: 26px;
}

.live-indicator {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 10px 16px;
    background: #e4f5e5;
    color: #26743b;
    border-radius: 25px;
    font-size: 13px;
    font-weight: bold;
}

.live-dot {
    height: 9px;
    width: 9px;
    border-radius: 50%;
    background: #2c9a45;
    animation: blink 1.2s infinite;
}

@keyframes blink {
    50% {
        opacity: .25;
    }
}

/* STATS */
.track-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 18px;
    margin-bottom: 25px;
}

.track-stat {
    padding: 22px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 5px 18px rgba(0,0,0,.05);
}

.track-stat span {
    color: var(--muted);
    font-size: 13px;
}

.track-stat h3 {
    font-size: 26px;
    margin-top: 9px;
    color: var(--primary);
}

/* MAIN LAYOUT */
.tracking-layout {
    display: grid;
    grid-template-columns: 1fr 330px;
    gap: 22px;
    align-items: stretch;
}

.map-card {
    background: white;
    padding: 12px;
    border-radius: 15px;
    box-shadow: 0 7px 22px rgba(0,0,0,.07);
}

.map-heading {
    padding: 12px 10px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}

.map-heading h3 {
    font-size: 19px;
}

.map-heading span {
    font-size: 12px;
    color: var(--muted);
}

#campusMap {
    height: 520px;
    width: 100%;
    border-radius: 10px;
    z-index: 1;
}

/* BUS PANEL */
.bus-panel {
    background: white;
    padding: 22px;
    border-radius: 15px;
    box-shadow: 0 7px 22px rgba(0,0,0,.07);
}

.bus-panel h3 {
    font-size: 20px;
    margin-bottom: 18px;
}

.bus-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.bus-item {
    padding: 15px;
    border: 1px solid #e7ecdf;
    border-radius: 10px;
    cursor: pointer;
    transition: .25s;
}

.bus-item:hover,
.bus-item.active {
    border-color: var(--primary);
    background: #f0f4e9;
}

.bus-item-top {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    align-items: center;
}

.bus-item strong {
    font-size: 14px;
}

.bus-item small {
    display: block;
    color: var(--muted);
    margin-top: 7px;
}

.bus-status {
    color: #26743b;
    background: #e4f5e5;
    border-radius: 20px;
    padding: 5px 8px;
    font-size: 10px;
    font-weight: bold;
}

/* SELECTED BUS */
.selected-bus {
    background: #edf1df;
    padding: 20px;
    border-radius: 12px;
    margin-top: 22px;
}

.selected-bus h4 {
    font-size: 17px;
    margin-bottom: 15px;
}

.bus-detail {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid #d7dfcd;
    font-size: 13px;
}

.bus-detail span {
    color: var(--muted);
}

.bus-detail strong {
    text-align: right;
}

/* MAP CONTROLS */
.map-controls {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 15px;
}

.map-button {
    border: none;
    padding: 11px 15px;
    border-radius: 7px;
    background: var(--primary);
    color: white;
    font-weight: bold;
    cursor: pointer;
}

.map-button:hover {
    background: #627b51;
}

.map-button.secondary {
    background: var(--accent);
    color: var(--dark);
}

/* LEGEND */
.map-legend {
    display: flex;
    gap: 18px;
    flex-wrap: wrap;
    padding: 15px 5px 5px;
    font-size: 12px;
    color: var(--muted);
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 7px;
}

.legend-dot {
    width: 11px;
    height: 11px;
    border-radius: 50%;
    background: var(--primary);
}

/* INFO */
.track-note {
    background: white;
    padding: 20px;
    border-radius: 12px;
    margin-top: 22px;
    border-left: 5px solid var(--primary);
}

.track-note h4 {
    margin-bottom: 8px;
}

.track-note p {
    color: var(--muted);
    line-height: 1.7;
    font-size: 13px;
}

/* CTA */
.track-cta {
    padding: 55px 20px;
    text-align: center;
    background: var(--primary);
    color: white;
}

.track-cta h2 {
    font-size: 29px;
    margin-bottom: 12px;
}

.track-cta p {
    line-height: 1.7;
    margin-bottom: 20px;
}

.track-cta a {
    display: inline-block;
    text-decoration: none;
    background: var(--accent);
    color: var(--dark);
    padding: 13px 25px;
    border-radius: 8px;
    font-weight: bold;
}

/* RESPONSIVE */
@media(max-width: 900px) {
    .tracking-layout {
        grid-template-columns: 1fr;
    }

    .bus-panel {
        order: -1;
    }

    #campusMap {
        height: 420px;
    }
}

@media(max-width: 600px) {
    .track-stats {
        grid-template-columns: 1fr;
    }

    .track-topbar {
        align-items: flex-start;
        flex-direction: column;
    }

    #campusMap {
        height: 350px;
    }

    .track-section {
        padding: 35px 0;
    }
}
</style>

<div class="track-page">

    <section class="track-hero">
        <div>
            <h1>Live Bus Tracking</h1>
            <p>
                Follow your campus bus, explore its route and
                check estimated arrival information with CampusRide.
            </p>
        </div>
    </section>

    <section class="track-section">
        <div class="track-container">

            <div class="track-topbar">
                <h2>Campus Bus Tracking Dashboard</h2>
                <div class="live-indicator">
                    <span class="live-dot"></span>
                    <span id="liveIndicatorText">
                        Connecting to live tracking…
                    </span>
                </div>
            </div>

            <div class="track-stats">

                <div class="track-stat">
                    <span>Tracked Vehicles</span>
                    <h3 id="totalBuses">0</h3>
                </div>

                <div class="track-stat">
                    <span>Live Locations</span>
                    <h3 id="activeBuses">0</h3>
                </div>

                <div class="track-stat">
                    <span>Selected Vehicle Speed</span>
                    <h3 id="averageSpeed">Unavailable</h3>
                </div>

            </div>

            <div class="tracking-layout">

                <div class="map-card">

                    <div class="map-heading">
                        <h3>Vehicle Location Map</h3>
                        <span id="lastUpdated">
                            Waiting for tracking data…
                        </span>
                    </div>

                    <div id="campusMap"
                         aria-label="Live campus bus map"></div>

                    <p id="mapNotice"
                       class="map-api-warning"
                       role="status"
                       hidden></p>

                    <div class="map-legend">

                        <div class="legend-item">
                            <span class="legend-dot"></span>
                            Tracked Bus
                        </div>

                        <div class="legend-item">
                            <span class="legend-dot"
                                  style="background:#d49a35;"></span>
                            Selected Route
                        </div>

                        <div class="legend-item">
                            <span class="legend-dot"
                                  style="background:#477fa5;"></span>
                            Campus Destination
                        </div>

                    </div>

                    <div class="map-controls">

                        <button class="map-button"
                                onclick="focusSelectedBus()">
                            Locate Selected Bus
                        </button>

                        <button class="map-button secondary"
                                onclick="showAllBuses()">
                            Show All Buses
                        </button>

                    </div>

                </div>

                <aside class="bus-panel">

                    <h3>Available Vehicles</h3>

                    <div class="bus-list"
                         id="busList"
                         aria-live="polite">
                        <p>Loading today’s trips…</p>
                    </div>

                    <div class="selected-bus">

                        <h4 id="selectedBusName">
                            No active trip selected
                        </h4>

                        <div class="bus-detail">
                            <span>Vehicle ID</span>
                            <strong id="selectedBusId">Unavailable</strong>
                        </div>

                        <div class="bus-detail">
                            <span>Route</span>
                            <strong id="selectedRoute">Unavailable</strong>
                        </div>

                        <div class="bus-detail">
                            <span>Driver</span>
                            <strong id="selectedDriver">Unavailable</strong>
                        </div>

                        <div class="bus-detail">
                            <span>Speed</span>
                            <strong id="selectedSpeed">Unavailable</strong>
                        </div>

                        <div class="bus-detail">
                            <span>Recorded At</span>
                            <strong id="selectedETA">Unavailable</strong>
                        </div>

                        <div class="bus-detail">
                            <span>Coordinates</span>
                            <strong id="selectedCoordinates">Unavailable</strong>
                        </div>

                        <div class="bus-detail">
                            <span>Destination</span>
                            <strong id="selectedDestination">Unavailable</strong>
                        </div>

                        <div class="bus-detail">
                            <span>GPS Status</span>
                            <strong id="selectedGpsStatus">
                                Waiting for a driver
                            </strong>
                        </div>

                    </div>

                </aside>

            </div>

            <div class="track-note">
                <h4>About live vehicle tracking</h4>
                <p>
                    Only trips started by an administrator are shown.
                    Drivers choose when to share GPS from their dashboard.
                    Locations refresh automatically every five seconds,
                    and outdated coordinates are never shown as live.
                </p>
            </div>

        </div>
    </section>

</div>

<script>
let buses = [];
let selectedTripId = null;
let campusMap = null;
let infoWindow = null;
let firstLiveLocationCentered = false;
let refreshInProgress = false;

const markers = new Map();
const busCards = new Map();

function locationStatusText(status) {
    const labels = {
        live: 'Bus is currently active',
        waiting_driver: 'Waiting for admin to start the trip',
        waiting_gps: 'Waiting for driver to start tracking',
        stale: 'Location is outdated',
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

function showBusInfo(bus, marker) {
    if (!infoWindow) return;

    const popup =
        `<strong>${escapeHtml(bus.vehicle_name)}</strong><br>` +
        `Vehicle: ${escapeHtml(bus.vehicle_number)}<br>` +
        `Route: ${escapeHtml(bus.route_name)}<br>` +
        `${escapeHtml(locationStatusText(bus.location_status))}`;

    infoWindow.setContent(popup);
    infoWindow.open({
        map: campusMap,
        anchor: marker
    });
}

function makeBusCard(bus) {
    const button = document.createElement('button');

    button.type = 'button';
    button.className = 'bus-item';
    button.dataset.tripId = String(bus.trip_id);

    button.addEventListener('click', () => {
        selectBus(bus.trip_id, true);
    });

    const top = document.createElement('span');
    top.className = 'bus-item-top';

    const title = document.createElement('strong');

    const status = document.createElement('span');
    status.className = 'bus-status';

    top.append(title, status);

    const meta = document.createElement('small');

    button.append(top, meta);

    return {
        button,
        title,
        status,
        meta
    };
}

function renderBusList() {
    const list = document.getElementById('busList');
    const present = new Set();

    for (const bus of buses) {
        const id = String(bus.trip_id);

        present.add(id);

        let card = busCards.get(id);

        if (!card) {
            card = makeBusCard(bus);
            busCards.set(id, card);
            list.appendChild(card.button);
        }

        card.title.textContent =
            `${bus.vehicle_name} (${bus.vehicle_number})`;

        card.status.textContent =
            locationStatusText(bus.location_status);

        card.meta.textContent =
            `${bus.route_name} · ${bus.driver_name}`;

        card.button.classList.toggle(
            'active',
            Number(bus.trip_id) === Number(selectedTripId)
        );
    }

    for (const [id, card] of busCards) {
        if (!present.has(id)) {
            card.button.remove();
            busCards.delete(id);
        }
    }

    if (buses.length === 0) {
        list.replaceChildren();
        busCards.clear();

        const message = document.createElement('p');

        message.textContent =
            'Waiting for an administrator to dispatch a trip.';

        list.appendChild(message);
    }
}

function selectedBus() {
    return buses.find(
        bus => Number(bus.trip_id) === Number(selectedTripId)
    ) || null;
}

function updateSelectedBus() {
    const bus = selectedBus();

    const fields = {
        selectedBusName: bus
            ? bus.vehicle_name
            : 'No active trip selected',

        selectedBusId: bus
            ? bus.vehicle_number
            : 'Unavailable',

        selectedRoute: bus
            ? bus.route_name
            : 'Unavailable',

        selectedDriver: bus
            ? bus.driver_name
            : 'Unavailable',

        selectedSpeed:
            bus && bus.speed !== null
                ? `${bus.speed} km/h`
                : 'Unavailable',

        selectedETA:
            bus && bus.recorded_at
                ? bus.recorded_at
                : 'Unavailable',

        selectedDestination: bus
            ? bus.destination
            : 'Unavailable',

        selectedCoordinates:
            bus && bus.location_status === 'live'
                ? `${Number(bus.latitude).toFixed(6)}, ${Number(bus.longitude).toFixed(6)}`
                : 'Unavailable',

        selectedGpsStatus: bus
            ? locationStatusText(bus.location_status)
            : 'Location unavailable'
    };

    for (const [id, value] of Object.entries(fields)) {
        document.getElementById(id).textContent = value;
    }

    document.getElementById('averageSpeed').textContent =
        bus && bus.speed !== null
            ? `${bus.speed} km/h`
            : 'Unavailable';
}

function updateMarkers() {
    if (!campusMap || !window.google || !google.maps) {
        return;
    }

    const liveIds = new Set();

    for (const bus of buses) {
        const id = String(bus.trip_id);

        const latitude = Number(bus.latitude);
        const longitude = Number(bus.longitude);

        if (
            bus.location_status !== 'live' ||
            !Number.isFinite(latitude) ||
            !Number.isFinite(longitude)
        ) {
            continue;
        }

        liveIds.add(id);

        let marker = markers.get(id);

        const position = {
            lat: latitude,
            lng: longitude
        };

        const selected =
            Number(bus.trip_id) === Number(selectedTripId);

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
                map: campusMap,
                position: position,
                title: `${bus.vehicle_name} (${bus.vehicle_number})`,
                icon: icon
            });

            marker.addListener('click', () => {
                const currentBus = buses.find(
                    item => String(item.trip_id) === id
                );

                if (!currentBus) return;

                selectBus(currentBus.trip_id, false);
                showBusInfo(currentBus, marker);
            });

            markers.set(id, marker);

        } else {
            marker.setPosition(position);
            marker.setIcon(icon);
        }

        if (!firstLiveLocationCentered) {
            campusMap.setCenter(position);
            campusMap.setZoom(15);
            firstLiveLocationCentered = true;
        }
    }

    for (const [id, marker] of markers) {
        if (!liveIds.has(id)) {
            marker.setMap(null);
            markers.delete(id);

            if (infoWindow) {
                infoWindow.close();
            }
        }
    }
}

function selectBus(tripId, focusMap) {
    selectedTripId = Number(tripId);

    renderBusList();
    updateSelectedBus();

    updateMarkers();

    if (focusMap) {
        focusSelectedBus();
    }
}

function focusSelectedBus() {
    const bus = selectedBus();

    if (
        !campusMap ||
        !bus ||
        bus.location_status !== 'live'
    ) {
        return;
    }

    const marker = markers.get(String(bus.trip_id));

    if (!marker) return;

    campusMap.panTo(marker.getPosition());
    campusMap.setZoom(16);

    showBusInfo(bus, marker);
}

function showAllBuses() {
    if (!campusMap || markers.size === 0) {
        return;
    }

    if (markers.size === 1) {
        const marker = markers.values().next().value;

        campusMap.panTo(marker.getPosition());
        campusMap.setZoom(15);

        return;
    }

    const bounds = new google.maps.LatLngBounds();

    for (const marker of markers.values()) {
        bounds.extend(marker.getPosition());
    }

    campusMap.fitBounds(bounds);
}

async function refreshLocations() {
    if (refreshInProgress) return;

    refreshInProgress = true;

    try {
        const response = await fetch('live_locations.php', {
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                Accept: 'application/json'
            }
        });

        if (response.status === 401) {
            window.location.href = 'login.php';
            return;
        }

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message ||
                'Tracking data could not be refreshed.'
            );
        }

        buses = Array.isArray(result.locations)
            ? result.locations
            : [];

        if (!selectedBus() && buses.length) {
            selectedTripId = Number(buses[0].trip_id);
        }

        if (buses.length === 0) {
            selectedTripId = null;
        }

        const liveCount = buses.filter(
            bus => bus.location_status === 'live'
        ).length;

        const tripCount = buses.filter(
            bus => bus.trip_status === 'ongoing'
        ).length;

        document.getElementById('totalBuses').textContent =
            String(tripCount);

        document.getElementById('activeBuses').textContent =
            String(liveCount);

        document.getElementById('liveIndicatorText').textContent =
            liveCount
                ? `${liveCount} live location${liveCount === 1 ? '' : 's'} · refreshes every 5 seconds`
                : (
                    tripCount
                        ? 'Waiting for driver GPS'
                        : 'Waiting for an active trip'
                );

        document.getElementById('lastUpdated').textContent =
            `Updated ${new Date().toLocaleTimeString()}`;

        renderBusList();
        updateSelectedBus();
        updateMarkers();

    } catch (error) {

        buses = buses.map(bus =>
            bus.location_status === 'live'
                ? {
                    ...bus,
                    location_status: 'stale',
                    latitude: null,
                    longitude: null,
                    speed: null
                }
                : bus
        );

        renderBusList();
        updateSelectedBus();
        updateMarkers();

        document.getElementById('liveIndicatorText').textContent =
            error.message || 'Unable to refresh live locations';

        document.getElementById('lastUpdated').textContent =
            'Connection error';

    } finally {
        refreshInProgress = false;
    }
}

window.selectBus = selectBus;
window.focusSelectedBus = focusSelectedBus;
window.showAllBuses = showAllBuses;

window.initCampusRideMap = function () {

    campusMap = new google.maps.Map(
        document.getElementById('campusMap'),
        {
            center: {
                lat: 20.5937,
                lng: 78.9629
            },
            zoom: 5,
            mapTypeControl: false,
            streetViewControl: false,
            fullscreenControl: true
        }
    );

    infoWindow = new google.maps.InfoWindow();

    updateMarkers();
};

window.gm_authFailure = function () {
    setMapNotice(
        'Google Maps could not authenticate this key. Check API enablement and website restrictions.'
    );
};

<?php if ($mapsApiKey === ''): ?>

setMapNotice(
    'Google Maps is not configured. Set GOOGLE_MAPS_API_KEY in the Apache environment and reload this page.'
);

<?php else: ?>

const mapsScript = document.createElement('script');

mapsScript.async = true;
mapsScript.defer = true;

mapsScript.src =
    'https://maps.googleapis.com/maps/api/js?key=' +
    encodeURIComponent(
        <?php
        echo json_encode(
            $mapsApiKey,
            JSON_HEX_TAG |
            JSON_HEX_APOS |
            JSON_HEX_QUOT |
            JSON_HEX_AMP
        );
        ?>
    ) +
    '&callback=initCampusRideMap';

mapsScript.onerror = () => {
    setMapNotice(
        'Google Maps failed to load. Check the API key and network connection.'
    );
};

document.head.appendChild(mapsScript);

<?php endif; ?>

refreshLocations();

window.setInterval(refreshLocations, 5000);
</script>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
