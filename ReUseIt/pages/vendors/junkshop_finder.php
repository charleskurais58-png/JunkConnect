<?php
// pages/vendors/junkshop_finder.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['vendor']);
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-map-marker-alt"></i> Find Junk Shops to Sell To</h2>
  <div class="small">Locate junk shops that buy your collected materials</div>

  <div style="display:grid; grid-template-columns:350px 1fr; gap:16px; margin-top:16px;">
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
      </select>
      <label style="margin-top:12px;">Max Distance (km)</label>
      <input type="number" id="filterDistance" value="10" min="1" max="50" style="width:100%;" />
      <button id="btnSearch" class="btn" style="width:100%; margin-top:16px;">
        <i class="fa-solid fa-search"></i> Search
      </button>
      <div id="junkshopList" style="margin-top:16px; max-height:500px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>
    <div class="card">
      <div id="junkshopMap" class="map-wrap" style="height:600px;"></div>
    </div>
  </div>
</div>

<script src="<?php echo $base; ?>/assets/js/map.js"></script>
<script>
(function(){
  if (window.MapUtils) {
    window.MapUtils.init('junkshopMap', { zoom: 12 });
    loadJunkshops();
  }

  async function loadJunkshops() {
    const material = document.getElementById('filterMaterial').value;
    const maxDistance = document.getElementById('filterDistance').value;
    try {
      const params = new URLSearchParams();
      if (material) params.append('material', material);
      if (maxDistance) params.append('maxDistance', maxDistance);
      const response = await fetch(`../../api/junkshops_list.php?${params.toString()}`);
      const shops = await response.json();
      if (window.MapUtils) {
        await window.MapUtils.loadJunkshops({ material, maxDistance });
      }
      renderJunkshopList(shops);
    } catch(e) {
      console.error('Error loading junkshops:', e);
    }
  }

  function renderJunkshopList(shops) {
    const el = document.getElementById('junkshopList');
    if (!shops || !shops.length) {
      el.innerHTML = '<div class="small">No junk shops found</div>';
      return;
    }
    el.innerHTML = shops.map(shop => {
      const distance = shop.distance ? `${shop.distance.toFixed(2)} km` : 'Distance unknown';
      return `
        <div style="padding:12px; border:1px solid #ddd; border-radius:8px; margin-bottom:8px;">
          <div style="font-weight:600;">${shop.name || 'Junk Shop'}</div>
          <div class="small">
            <i class="fa-solid fa-location-dot"></i> ${shop.location_address || shop.address || '—'}<br>
            <i class="fa-solid fa-phone"></i> ${shop.contact_phone || shop.phone || '—'}<br>
            <i class="fa-solid fa-ruler"></i> ${distance}
          </div>
          <button class="btn small" onclick="contactShop(${shop.user_id || shop.id})" style="width:100%; margin-top:8px;">
            <i class="fa-solid fa-handshake"></i> Sell Items
          </button>
        </div>
      `;
    }).join('');
  }

  window.contactShop = function(userId) {
    window.location.href = `chat.php?user_id=${userId}`;
  };

  document.getElementById('btnSearch').addEventListener('click', loadJunkshops);
  document.getElementById('filterMaterial').addEventListener('change', loadJunkshops);
  document.getElementById('filterDistance').addEventListener('change', loadJunkshops);
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

