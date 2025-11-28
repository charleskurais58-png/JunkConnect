<?php
// pages/vendors/dashboard.php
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

// Get vendor stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT t.id) as total_purchases,
        COALESCE(SUM(CASE WHEN t.status = 'completed' THEN t.amount ELSE 0 END), 0) as total_spent,
        COUNT(CASE WHEN t.status = 'pending' THEN 1 END) as pending_pickups
    FROM transactions t
    WHERE t.buyer_id = :user_id
");
$stmt->execute(['user_id' => $userId]);
$stats = $stmt->fetch();
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
  <div>
    <h2>Junk Vendor Dashboard</h2>
    <div class="small">Welcome back, <?php echo htmlspecialchars($_SESSION['user']['name']); ?>!</div>
  </div>
  <div style="display:flex; gap:10px; align-items:center;">
    <div class="card stat">
      <div class="small">Total Purchases</div>
      <div style="font-weight:700"><?php echo $stats['total_purchases'] ?? 0; ?></div>
    </div>
    <div class="card stat">
      <div class="small">Pending Pickups</div>
      <div style="font-weight:700"><?php echo $stats['pending_pickups'] ?? 0; ?></div>
    </div>
    <div class="card stat">
      <div class="small">Total Spent</div>
      <div style="font-weight:700">₱<?php echo number_format($stats['total_spent'] ?? 0, 2); ?></div>
    </div>
  </div>
</div>

<div style="display:grid; grid-template-columns:1fr 400px; gap:12px; margin-top:12px;">
  <div>
    <!-- Available Items for Purchase -->
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-shopping-cart"></i> Available Items for Purchase</strong>
        <a href="<?php echo $base; ?>/pages/vendors/marketplace.php" class="btn alt"><i class="fa-solid fa-search"></i> Browse</a>
      </div>
      <div id="availableItems" style="max-height:300px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>

    <!-- Purchase Requests -->
    <div class="card" style="margin-top:12px;">
      <strong><i class="fa-solid fa-file-invoice"></i> Your Purchase Requests</strong>
      <div id="purchaseRequests" style="max-height:250px; overflow-y:auto; margin-top:12px;">
        <div class="small">Loading...</div>
      </div>
    </div>

    <!-- Inventory -->
    <div class="card" style="margin-top:12px;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-boxes"></i> Collected Items</strong>
        <a href="<?php echo $base; ?>/pages/vendors/inventory.php" class="btn alt small">Manage</a>
      </div>
      <div id="inventoryList" style="max-height:200px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>
  </div>

  <div>
    <!-- Nearby Junk Shops -->
    <div class="card">
      <strong><i class="fa-solid fa-map"></i> Nearby Junk Shops</strong>
      <div id="miniMap" class="map-wrap" style="height:250px; margin-top:12px;"></div>
      <a href="<?php echo $base; ?>/pages/vendors/junkshop_finder.php" class="btn alt small" style="width:100%; margin-top:8px;">Find More</a>
    </div>

    <!-- Quick Actions -->
    <div class="card" style="margin-top:12px;">
      <strong><i class="fa-solid fa-bolt"></i> Quick Actions</strong>
      <div style="display:flex; flex-direction:column; gap:8px; margin-top:12px;">
        <a href="<?php echo $base; ?>/pages/vendors/marketplace.php" class="btn"><i class="fa-solid fa-store"></i> Browse Marketplace</a>
        <a href="<?php echo $base; ?>/pages/vendors/collection.php" class="btn alt"><i class="fa-solid fa-route"></i> Manage Routes</a>
        <a href="<?php echo $base; ?>/pages/vendors/inventory.php" class="btn alt"><i class="fa-solid fa-boxes"></i> View Inventory</a>
        <a href="<?php echo $base; ?>/pages/vendors/transactions.php" class="btn alt"><i class="fa-solid fa-history"></i> Transaction History</a>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  // Load available items
  async function loadAvailableItems() {
    try {
      const res = await fetch('../../api/posts_list.php');
      const items = await res.json();
      const el = document.getElementById('availableItems');
      
      if (!items || !items.length) {
        el.innerHTML = '<div class="small">No items available</div>';
        return;
      }

      el.innerHTML = items.slice(0, 5).map(item => `
        <div style="padding:8px; border-bottom:1px solid #eee;">
          <div style="font-weight:600">${item.title || 'Untitled'}</div>
          <div class="small">${item.material || '—'} • ${item.qty || 0} ${item.unit || 'kg'} • ₱${Number(item.price || 0).toFixed(2)}</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
    }
  }

  // Load purchase requests
  async function loadPurchaseRequests() {
    try {
      const res = await fetch('../../api/purchase_requests_list.php?type=sent');
      const requests = await res.json();
      const el = document.getElementById('purchaseRequests');
      
      if (!requests || !requests.length) {
        el.innerHTML = '<div class="small">No purchase requests</div>';
        return;
      }

      el.innerHTML = requests.slice(0, 5).map(req => `
        <div style="padding:8px; border-bottom:1px solid #eee;">
          <div style="font-weight:600">${req.item_title || 'Item'}</div>
          <div class="small">Status: ${req.status || 'pending'} • ₱${Number(req.proposed_price || 0).toFixed(2)}</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
    }
  }

  // Load inventory
  async function loadInventory() {
    try {
      const res = await fetch('../../api/inventory_list.php?owner_id=<?php echo $userId; ?>');
      const inventory = await res.json();
      const el = document.getElementById('inventoryList');
      
      if (!inventory || !inventory.length) {
        el.innerHTML = '<div class="small">No items in inventory</div>';
        return;
      }

      el.innerHTML = inventory.slice(0, 5).map(item => `
        <div style="padding:8px; border-bottom:1px solid #eee;">
          <div style="font-weight:600">${item.material || '—'}</div>
          <div class="small">${item.qty || 0} ${item.unit || 'kg'}</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
    }
  }

  // Initialize map
  if (window.MapUtils) {
    window.MapUtils.init('miniMap', { zoom: 12 });
    window.MapUtils.loadJunkshops({});
  }

  // Load all data
  loadAvailableItems();
  loadPurchaseRequests();
  loadInventory();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

