<?php
// pages/homeowners/junkshop_finder.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
if (empty($_SESSION['user'])) {
    $base = compute_base_url();
    header("Location: {$base}/index.php");
    exit;
}
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-map-marker-alt"></i> Nearby Junkshop Finder</h2>
  <div class="small">Find junkshops and junk vendors in your area</div>

  <div style="display:grid; grid-template-columns:350px 1fr; gap:16px; margin-top:16px;">
    <!-- Filters Sidebar -->
    <div class="card">
      <h3 style="margin-top:0;">Filters</h3>
      
      <label>Material Type</label>
      <select id="filterMaterial" style="width:100%;">
        <option value="">All Materials</option>
        <option value="Plastic">Plastic</option>
        <option value="Aluminum">Aluminum</option>
        <option value="Glass">Glass</option>
        <option value="Paper">Paper</option>
        <option value="Electronics">Electronics</option>
        <option value="Metal">Metal</option>
        <option value="Furniture">Furniture</option>
      </select>

      <label style="margin-top:12px;">Maximum Distance (km)</label>
      <input type="number" id="filterDistance" value="10" min="1" max="50" step="1" style="width:100%;" />

      <label style="margin-top:12px;">Search by Name</label>
      <input type="text" id="filterName" placeholder="Junkshop name..." style="width:100%;" />

      <button id="btnSearch" class="btn" style="width:100%; margin-top:16px;">
        <i class="fa-solid fa-search"></i> Search
      </button>
      <button id="btnUseGPS" class="btn alt" style="width:100%; margin-top:8px;">
        <i class="fa-solid fa-crosshairs"></i> Use My GPS Location
      </button>
      <button id="btnCenterMamburao" class="btn alt small" style="width:100%; margin-top:8px;">
        <i class="fa-solid fa-map-marker-alt"></i> Center on Mamburao
      </button>

      <div id="junkshopList" style="margin-top:16px; max-height:500px; overflow-y:auto;">
        <div class="small">Loading junkshops...</div>
      </div>
    </div>

    <!-- Map View -->
    <div class="card">
      <div id="junkshopMap" class="map-wrap" style="height:600px;"></div>
    </div>
  </div>
</div>

<script src="<?php echo $base; ?>/assets/js/map.js"></script>
<script>
(function(){
  let currentShops = [];

  // Initialize map centered on Mamburao
  if (window.MapUtils) {
    window.MapUtils.init('junkshopMap', { 
      center: [13.2833, 120.4667], // Mamburao, Occidental Mindoro
      zoom: 12,
      getUserLocation: true
    });
    loadJunkshops();
  }

  async function loadJunkshops() {
    const material = document.getElementById('filterMaterial').value;
    const maxDistance = document.getElementById('filterDistance').value;
    const name = document.getElementById('filterName').value.trim();

    try {
      const params = new URLSearchParams();
      if (material) params.append('material', material);
      if (maxDistance) params.append('maxDistance', maxDistance);

      const response = await fetch(`../../api/junkshops_list.php?${params.toString()}`);
      let shops = await response.json();

      // Filter by name if provided
      if (name) {
        shops = shops.filter(shop => 
          (shop.name || '').toLowerCase().includes(name.toLowerCase())
        );
      }

      currentShops = shops;

      // Update map
      if (window.MapUtils) {
        await window.MapUtils.loadJunkshops({ material, maxDistance });
      }

      // Update list
      renderJunkshopList(shops);
    } catch(e) {
      console.error('Error loading junkshops:', e);
      document.getElementById('junkshopList').innerHTML = '<div class="small">Failed to load junkshops</div>';
    }
  }

  function renderJunkshopList(shops) {
    const el = document.getElementById('junkshopList');
    
    if (!shops || !shops.length) {
      el.innerHTML = '<div class="small">No junkshops found matching your criteria</div>';
      return;
    }

    el.innerHTML = shops.map(shop => {
      const distance = shop.distance ? `${shop.distance.toFixed(2)} km` : 'Distance unknown';
      const materials = Array.isArray(shop.materials_accepted) 
        ? shop.materials_accepted.join(', ') 
        : (shop.materials_accepted || 'All materials');
      
      return `
        <div style="padding:12px; border:1px solid #ddd; border-radius:8px; margin-bottom:8px; cursor:pointer;" 
             onclick="focusOnShop(${shop.lat}, ${shop.lng})">
          <div style="font-weight:600; margin-bottom:4px;">${shop.name || 'Junkshop'}</div>
          <div class="small" style="margin-bottom:4px;">
            <i class="fa-solid fa-location-dot"></i> ${shop.location_address || shop.address || 'Address not provided'}<br>
            <i class="fa-solid fa-phone"></i> ${shop.contact_phone || shop.phone || 'No phone'}<br>
            <i class="fa-solid fa-ruler"></i> ${distance}<br>
            <i class="fa-solid fa-recycle"></i> ${materials}
          </div>
          <div style="margin-top:8px;">
            <button class="btn small" onclick="contactShop(${shop.user_id || shop.id}, event)" style="width:100%;">
              <i class="fa-solid fa-envelope"></i> Contact
            </button>
          </div>
        </div>
      `;
    }).join('');
  }

  // Focus map on specific shop
  window.focusOnShop = function(lat, lng) {
    if (window.MapUtils && window.MapUtils.getMap()) {
      const map = window.MapUtils.getMap();
      map.setView([lat, lng], 15);
    }
  };

  // Contact shop
  window.contactShop = function(userId, event) {
    if (event) event.stopPropagation();
    window.location.href = `chat.php?user_id=${userId}`;
  };

  // Use GPS location
  document.getElementById('btnUseGPS')?.addEventListener('click', () => {
    if (window.MapUtils && navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(
        (position) => {
          const location = [position.coords.latitude, position.coords.longitude];
          window.MapUtils.setUserLocation(location[0], location[1]);
          loadJunkshops();
        },
        (error) => {
          alert('GPS not available. Using Mamburao as default location.');
          window.MapUtils.centerOnMamburao();
          loadJunkshops();
        }
      );
    }
  });

  // Center on Mamburao
  document.getElementById('btnCenterMamburao')?.addEventListener('click', () => {
    if (window.MapUtils) {
      window.MapUtils.centerOnMamburao();
      loadJunkshops();
    }
  });

  // Search button
  document.getElementById('btnSearch').addEventListener('click', loadJunkshops);

  // Auto-search on filter change
  document.getElementById('filterMaterial').addEventListener('change', loadJunkshops);
  document.getElementById('filterDistance').addEventListener('change', loadJunkshops);
  document.getElementById('filterName').addEventListener('keyup', (e) => {
    if (e.key === 'Enter') loadJunkshops();
  });
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

