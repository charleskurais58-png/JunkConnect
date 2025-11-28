<?php
require_once __DIR__ . '/../../includes/db_connect.php';
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2>LGU Map</h2>
  <div class="small">View activity across barangays.</div>
  <div id="lguMap" class="map-wrap" style="margin-top:8px;"></div>
</div>

<script src="<?php echo $base; ?>/assets/js/map.js"></script>
<script>
(function(){
  if (typeof L === 'undefined') {
    document.getElementById('lguMap').innerHTML = '<div style="padding:20px; text-align:center; color:#666;">Map library not available. Please check your internet connection.</div>';
    return;
  }
  
  if (window.MapUtils) {
    window.MapUtils.init('lguMap', { 
      center: [13.2833, 120.4667], // Mamburao, Occidental Mindoro
      zoom: 12,
      getUserLocation: false
    });
  } else {
    const map = L.map('lguMap', { center:[13.2833,120.4667], zoom:12 });
    const tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      errorTileUrl: 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMjU2IiBoZWlnaHQ9IjI1NiIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj48cmVjdCB3aWR0aD0iMjU2IiBoZWlnaHQ9IjI1NiIgZmlsbD0iI2Y1ZjVmNSIvPjx0ZXh0IHg9IjUwJSIgeT0iNTAlIiBmb250LWZhbWlseT0iQXJpYWwiIGZvbnQtc2l6ZT0iMTQiIGZpbGw9IiM5OTk5OTkiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGR5PSIuM2VtIj5NYW1idXJhbywgT2NjaWRlbnRhbCBNaW5kb3JvPC90ZXh0Pjwvc3ZnPg=='
    });
    tileLayer.addTo(map);
  }
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

