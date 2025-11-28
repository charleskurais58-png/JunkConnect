<?php
// pages/homeowners/gps_tracker.php - Real-time GPS Tracking
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['homeowner', 'business', 'vendor']);
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-location-crosshairs"></i> Real-time GPS Tracker</h2>
  <div class="small">Track your location in real-time. Default: Mamburao, Occidental Mindoro</div>

  <div style="display:grid; grid-template-columns:350px 1fr; gap:16px; margin-top:16px;">
    <div class="card">
      <h3 style="margin-top:0;">GPS Controls</h3>
      
      <div style="margin-bottom:16px; padding:12px; background:#f0f7ff; border-radius:8px;">
        <div style="font-weight:600; margin-bottom:8px;">📍 Current Location</div>
        <div id="currentLocation" class="small">
          <div>Latitude: <span id="currentLat">13.2833</span></div>
          <div>Longitude: <span id="currentLng">120.4667</span></div>
          <div>Status: <span id="gpsStatus">Ready</span></div>
        </div>
      </div>

      <button id="btnStartGPS" class="btn" style="width:100%; margin-bottom:8px;">
        <i class="fa-solid fa-play"></i> Start GPS Tracking
      </button>
      <button id="btnStopGPS" class="btn alt" style="width:100%; margin-bottom:8px;" disabled>
        <i class="fa-solid fa-stop"></i> Stop Tracking
      </button>
      <button id="btnCenterMamburao" class="btn alt" style="width:100%; margin-bottom:8px;">
        <i class="fa-solid fa-map-marker-alt"></i> Center on Mamburao
      </button>
      <button id="btnSaveLocation" class="btn alt" style="width:100%;">
        <i class="fa-solid fa-save"></i> Save Current Location
      </button>

      <div style="margin-top:16px; padding:12px; background:#fff3cd; border-radius:8px;">
        <div style="font-weight:600; margin-bottom:4px;">ℹ️ Info</div>
        <div class="small">
          • Real-time GPS updates every second<br>
          • Works offline (uses cached location)<br>
          • Default: Mamburao, Occidental Mindoro<br>
          • Accuracy depends on device GPS
        </div>
      </div>
    </div>

    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong>Live Map</strong>
        <div id="trackingIndicator" style="display:none; padding:4px 8px; background:#dc3545; color:white; border-radius:4px; font-size:11px;">
          <i class="fa-solid fa-circle" style="animation:pulse 1s infinite;"></i> Tracking
        </div>
      </div>
      <div id="gpsMap" class="map-wrap" style="height:600px;"></div>
    </div>
  </div>
</div>

<style>
@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.5; }
}
</style>

<script src="<?php echo $base; ?>/assets/js/map.js"></script>
<script>
(function(){
  let trackingCallback = null;

  // Initialize map centered on Mamburao
  if (window.MapUtils) {
    window.MapUtils.init('gpsMap', { 
      center: [13.2833, 120.4667], // Mamburao
      zoom: 13,
      getUserLocation: true
    });
  }

  // Update location display
  function updateLocationDisplay(lat, lng, accuracy) {
    document.getElementById('currentLat').textContent = lat.toFixed(6);
    document.getElementById('currentLng').textContent = lng.toFixed(6);
    const statusEl = document.getElementById('gpsStatus');
    if (accuracy) {
      statusEl.textContent = `Active (±${Math.round(accuracy)}m)`;
      statusEl.style.color = '#28a745';
    } else {
      statusEl.textContent = 'Ready';
      statusEl.style.color = '#666';
    }
  }

  // Start GPS tracking
  document.getElementById('btnStartGPS').addEventListener('click', () => {
    if (window.MapUtils) {
      trackingCallback = (location, accuracy) => {
        updateLocationDisplay(location[0], location[1], accuracy);
      };
      
      window.MapUtils.startGPSTracking(trackingCallback);
      
      document.getElementById('btnStartGPS').disabled = true;
      document.getElementById('btnStopGPS').disabled = false;
      document.getElementById('trackingIndicator').style.display = 'block';
      document.getElementById('gpsStatus').textContent = 'Tracking...';
      document.getElementById('gpsStatus').style.color = '#dc3545';
    }
  });

  // Stop GPS tracking
  document.getElementById('btnStopGPS').addEventListener('click', () => {
    if (window.MapUtils) {
      window.MapUtils.stopGPSTracking();
      document.getElementById('btnStartGPS').disabled = false;
      document.getElementById('btnStopGPS').disabled = true;
      document.getElementById('trackingIndicator').style.display = 'none';
      document.getElementById('gpsStatus').textContent = 'Stopped';
      document.getElementById('gpsStatus').style.color = '#666';
    }
  });

  // Center on Mamburao
  document.getElementById('btnCenterMamburao').addEventListener('click', () => {
    if (window.MapUtils) {
      window.MapUtils.centerOnMamburao();
      const mamburao = window.MapUtils.getMamburaoCenter();
      updateLocationDisplay(mamburao[0], mamburao[1], null);
    }
  });

  // Save location
  document.getElementById('btnSaveLocation').addEventListener('click', async () => {
    if (window.MapUtils) {
      const location = window.MapUtils.getUserLocation();
      const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
      
      try {
        const res = await fetch('../../api/save_user_location.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            lat: location[0],
            lng: location[1],
            csrf: csrf
          })
        });
        
        const result = await res.json();
        if (result.ok) {
          alert('Location saved successfully!');
        } else {
          alert(result.error || 'Failed to save location');
        }
      } catch(err) {
        console.error(err);
        alert('Failed to save location');
      }
    }
  });

  // Initial location display
  if (window.MapUtils) {
    const location = window.MapUtils.getUserLocation();
    updateLocationDisplay(location[0], location[1], null);
  }
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

