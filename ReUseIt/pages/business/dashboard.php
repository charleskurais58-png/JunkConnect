<?php
// pages/business/dashboard.php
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

// Get business stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT p.id) as total_items,
        COALESCE(SUM(CASE WHEN t.status = 'completed' THEN t.amount ELSE 0 END), 0) as total_earnings,
        COALESCE(SUM(CASE WHEN t.status = 'completed' THEN p.qty ELSE 0 END), 0) as total_waste_sold,
        COUNT(CASE WHEN t.status = 'pending' THEN 1 END) as pending_pickups
    FROM posts p
    LEFT JOIN transactions t ON t.item_id = p.id AND t.seller_id = :user_id
    WHERE p.owner_id = :user_id
");
$stmt->execute(['user_id' => $userId]);
$stats = $stmt->fetch();
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
  <div>
    <h2>Business Owner Dashboard</h2>
    <div class="small">Welcome back, <?php echo htmlspecialchars($_SESSION['user']['name']); ?>!</div>
  </div>
  <div style="display:flex; gap:10px; align-items:center;">
    <div class="card stat">
      <div class="small">Bulk Items</div>
      <div style="font-weight:700"><?php echo $stats['total_items'] ?? 0; ?></div>
    </div>
    <div class="card stat">
      <div class="small">Pending Pickups</div>
      <div style="font-weight:700"><?php echo $stats['pending_pickups'] ?? 0; ?></div>
    </div>
    <div class="card stat">
      <div class="small">Waste Reduced</div>
      <div style="font-weight:700"><?php echo number_format($stats['total_waste_sold'] ?? 0, 2); ?> kg</div>
    </div>
    <div class="card stat">
      <div class="small">Total Earnings</div>
      <div style="font-weight:700">₱<?php echo number_format($stats['total_earnings'] ?? 0, 2); ?></div>
    </div>
  </div>
</div>

<div style="display:grid; grid-template-columns:1fr 400px; gap:12px; margin-top:12px;">
  <div>
    <!-- Bulk Waste Items -->
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-boxes"></i> Your Bulk Waste Items</strong>
        <a href="<?php echo $base; ?>/pages/business/waste_listing.php" class="btn alt"><i class="fa-solid fa-plus"></i> Add Bulk Item</a>
      </div>
      <div id="bulkItemsList" style="max-height:300px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>

    <!-- Scheduled Pickups -->
    <div class="card" style="margin-top:12px;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-calendar"></i> Scheduled Pickups</strong>
        <a href="<?php echo $base; ?>/pages/business/pickup_schedule.php" class="btn alt small">Schedule</a>
      </div>
      <div id="pickupSchedules" style="max-height:250px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card" style="margin-top:12px;">
      <strong><i class="fa-solid fa-exchange-alt"></i> Recent Transactions</strong>
      <div id="recentTransactions" style="max-height:200px; overflow-y:auto; margin-top:12px;">
        <div class="small">Loading...</div>
      </div>
    </div>
  </div>

  <div>
    <!-- Analytics Chart -->
    <div class="card">
      <strong><i class="fa-solid fa-chart-line"></i> Waste Reduction Trends</strong>
      <canvas id="wasteChart" style="max-height:250px; margin-top:12px;"></canvas>
    </div>

    <!-- Quick Actions -->
    <div class="card" style="margin-top:12px;">
      <strong><i class="fa-solid fa-bolt"></i> Quick Actions</strong>
      <div style="display:flex; flex-direction:column; gap:8px; margin-top:12px;">
        <a href="<?php echo $base; ?>/pages/business/marketplace.php" class="btn"><i class="fa-solid fa-store"></i> Browse Marketplace</a>
        <a href="<?php echo $base; ?>/pages/business/waste_listing.php" class="btn alt"><i class="fa-solid fa-plus-circle"></i> Add Bulk Waste</a>
        <a href="<?php echo $base; ?>/pages/business/junkshop_finder.php" class="btn alt"><i class="fa-solid fa-search"></i> Find Junkshops</a>
        <a href="<?php echo $base; ?>/pages/business/reports.php" class="btn alt"><i class="fa-solid fa-chart-bar"></i> View Reports</a>
      </div>
    </div>

    <!-- Nearby Junkshops -->
    <div class="card" style="margin-top:12px;">
      <strong><i class="fa-solid fa-map"></i> Nearby Junkshops</strong>
      <div id="miniMap" class="map-wrap" style="height:200px; margin-top:12px;"></div>
      <a href="<?php echo $base; ?>/pages/business/junkshop_finder.php" class="btn alt small" style="width:100%; margin-top:8px;">View All</a>
    </div>
  </div>
</div>

<script src="<?php echo $base; ?>/assets/js/map.js"></script>
<script>
(function(){
  // Load bulk items
  async function loadBulkItems() {
    try {
      const res = await fetch('../../api/posts_list.php?owner_only=1');
      const items = await res.json();
      const el = document.getElementById('bulkItemsList');
      
      if (!items || !items.length) {
        el.innerHTML = '<div class="small">No bulk items listed yet. <a href="waste_listing.php">Add your first item</a></div>';
        return;
      }

      el.innerHTML = items.slice(0, 5).map(item => `
        <div style="padding:8px; border-bottom:1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
          <div>
            <div style="font-weight:600">${item.title || 'Untitled'}</div>
            <div class="small">${item.material || '—'} • ${item.qty || 0} ${item.unit || 'kg'}</div>
          </div>
          <div style="font-weight:700">₱${Number(item.price || 0).toFixed(2)}</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
      document.getElementById('bulkItemsList').innerHTML = '<div class="small">Failed to load items</div>';
    }
  }

  // Load pickup schedules
  async function loadPickupSchedules() {
    try {
      const res = await fetch('../../api/pickup_schedules_list.php?user_id=<?php echo $userId; ?>');
      const schedules = await res.json();
      const el = document.getElementById('pickupSchedules');
      
      if (!schedules || !schedules.length) {
        el.innerHTML = '<div class="small">No scheduled pickups</div>';
        return;
      }

      el.innerHTML = schedules.slice(0, 5).map(schedule => `
        <div style="padding:8px; border-bottom:1px solid #eee;">
          <div style="font-weight:600">${schedule.scheduled_date || '—'}</div>
          <div class="small">Status: ${schedule.status || 'scheduled'}</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
      document.getElementById('pickupSchedules').innerHTML = '<div class="small">Failed to load schedules</div>';
    }
  }

  // Load recent transactions
  async function loadRecentTransactions() {
    try {
      const res = await fetch('../../api/transactions_list.php');
      const transactions = await res.json();
      const el = document.getElementById('recentTransactions');
      
      if (!transactions || !transactions.length) {
        el.innerHTML = '<div class="small">No transactions yet</div>';
        return;
      }

      el.innerHTML = transactions.slice(0, 5).map(tx => `
        <div style="padding:8px; border-bottom:1px solid #eee;">
          <div style="display:flex; justify-content:space-between;">
            <div>
              <div style="font-weight:600">${tx.item || '—'}</div>
              <div class="small">${tx.created_at || ''}</div>
            </div>
            <div style="text-align:right;">
              <div style="font-weight:700">₱${Number(tx.amount || 0).toFixed(2)}</div>
              <span class="badge ${tx.status}">${tx.status || 'pending'}</span>
            </div>
          </div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
    }
  }

  // Initialize chart
  if (typeof Chart !== 'undefined') {
    const ctx = document.getElementById('wasteChart');
    if (ctx) {
      new Chart(ctx, {
        type: 'line',
        data: {
          labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
          datasets: [{
            label: 'Waste Reduced (kg)',
            data: [120, 190, 300, 250, 400, 350],
            borderColor: '#2f7a3a',
            backgroundColor: 'rgba(47, 122, 58, 0.1)',
            tension: 0.4
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: { display: false }
          }
        }
      });
    }
  }

  // Initialize map
  if (window.MapUtils) {
    window.MapUtils.init('miniMap', { zoom: 12 });
    window.MapUtils.loadJunkshops({});
  }

  // Load all data
  loadBulkItems();
  loadPickupSchedules();
  loadRecentTransactions();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
