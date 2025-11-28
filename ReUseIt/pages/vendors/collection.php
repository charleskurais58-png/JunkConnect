<?php
// pages/vendors/collection.php - Route & Pickup Management
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
if (empty($_SESSION['user'])) {
    $base = compute_base_url();
    header("Location: {$base}/index.php");
    exit;
}
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-route"></i> Route & Pickup Management</h2>
  <div class="small">Plan and manage your collection routes efficiently</div>

  <div style="display:grid; grid-template-columns:1fr 400px; gap:16px; margin-top:16px;">
    <div class="card">
      <strong>Scheduled Pickups</strong>
      <div id="pickupList" style="margin-top:12px; max-height:500px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>

    <div class="card">
      <strong>Route Map</strong>
      <div id="routeMap" class="map-wrap" style="height:500px; margin-top:12px;"></div>
    </div>
  </div>
</div>

<script src="<?php echo $base; ?>/assets/js/map.js"></script>
<script>
(function(){
  async function loadPickups() {
    try {
      const res = await fetch('../../api/pickup_schedules_list.php');
      const pickups = await res.json();
      const el = document.getElementById('pickupList');
      
      if (!pickups || !pickups.length) {
        el.innerHTML = '<div class="small">No scheduled pickups</div>';
        return;
      }

      el.innerHTML = pickups.map(pickup => `
        <div style="padding:12px; border:1px solid #ddd; border-radius:8px; margin-bottom:8px;">
          <div style="font-weight:600; margin-bottom:4px;">${pickup.seller_name || 'Seller'}</div>
          <div class="small">
            Date: ${pickup.scheduled_date || '—'}<br>
            Status: ${pickup.status || 'scheduled'}<br>
            Amount: ₱${Number(pickup.amount || 0).toFixed(2)}
          </div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
    }
  }

  if (window.MapUtils) {
    window.MapUtils.init('routeMap', { zoom: 12 });
  }

  loadPickups();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
