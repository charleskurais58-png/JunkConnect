<?php
// pages/junkshops/dashboard.php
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

// Get junkshop stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT pr.id) as incoming_requests,
        COUNT(DISTINCT t.id) as total_trades,
        COALESCE(SUM(CASE WHEN t.status = 'completed' THEN t.amount ELSE 0 END), 0) as total_earnings
    FROM purchase_requests pr
    LEFT JOIN transactions t ON t.buyer_id = :user_id OR t.seller_id = :user_id
    WHERE pr.seller_id = :user_id AND pr.status = 'pending'
");
$stmt->execute(['user_id' => $userId]);
$stats = $stmt->fetch();
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
  <div>
    <h2>Junk Shop Dashboard</h2>
    <div class="small">Welcome back, <?php echo htmlspecialchars($_SESSION['user']['name']); ?>!</div>
  </div>
  <div style="display:flex; gap:10px; align-items:center;">
    <div class="card stat">
      <div class="small">Incoming Requests</div>
      <div style="font-weight:700"><?php echo $stats['incoming_requests'] ?? 0; ?></div>
    </div>
    <div class="card stat">
      <div class="small">Total Trades</div>
      <div style="font-weight:700"><?php echo $stats['total_trades'] ?? 0; ?></div>
    </div>
    <div class="card stat">
      <div class="small">Total Earnings</div>
      <div style="font-weight:700">₱<?php echo number_format($stats['total_earnings'] ?? 0, 2); ?></div>
    </div>
  </div>
</div>

<div style="display:grid; grid-template-columns:1fr 400px; gap:12px; margin-top:12px;">
  <div>
    <!-- Trade/Purchase Requests -->
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-inbox"></i> Incoming Trade Requests</strong>
        <a href="<?php echo $base; ?>/pages/junkshops/requests.php" class="btn alt"><i class="fa-solid fa-eye"></i> View All</a>
      </div>
      <div id="tradeRequests" style="max-height:300px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>

    <!-- Inventory Overview -->
    <div class="card" style="margin-top:12px;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-boxes"></i> Current Inventory</strong>
        <a href="<?php echo $base; ?>/pages/junkshops/inventory.php" class="btn alt small">Manage</a>
      </div>
      <div id="inventoryOverview" style="max-height:250px; overflow-y:auto;">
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
    <!-- Pricing Overview -->
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-tags"></i> Material Pricing</strong>
        <a href="<?php echo $base; ?>/pages/junkshops/pricing.php" class="btn alt small">Update</a>
      </div>
      <div id="pricingList" style="max-height:250px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="card" style="margin-top:12px;">
      <strong><i class="fa-solid fa-bolt"></i> Quick Actions</strong>
      <div style="display:flex; flex-direction:column; gap:8px; margin-top:12px;">
        <a href="<?php echo $base; ?>/pages/junkshops/requests.php" class="btn"><i class="fa-solid fa-inbox"></i> Manage Requests</a>
        <a href="<?php echo $base; ?>/pages/junkshops/inventory.php" class="btn alt"><i class="fa-solid fa-boxes"></i> Manage Inventory</a>
        <a href="<?php echo $base; ?>/pages/junkshops/pricing.php" class="btn alt"><i class="fa-solid fa-tags"></i> Update Pricing</a>
        <a href="<?php echo $base; ?>/pages/junkshops/reports.php" class="btn alt"><i class="fa-solid fa-chart-bar"></i> View Reports</a>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  // Load trade requests
  async function loadTradeRequests() {
    try {
      const res = await fetch('../../api/purchase_requests_list.php?type=received');
      const requests = await res.json();
      const el = document.getElementById('tradeRequests');
      
      if (!requests || !requests.length) {
        el.innerHTML = '<div class="small">No incoming requests</div>';
        return;
      }

      el.innerHTML = requests.slice(0, 5).map(req => `
        <div style="padding:12px; border:1px solid #ddd; border-radius:8px; margin-bottom:8px;">
          <div style="font-weight:600; margin-bottom:4px;">${req.item_title || 'Item'}</div>
          <div class="small">
            From: ${req.buyer_name || 'Unknown'}<br>
            Quantity: ${req.quantity || 0} ${req.unit || 'kg'}<br>
            Price: ₱${Number(req.proposed_price || 0).toFixed(2)}<br>
            Status: ${req.status || 'pending'}
          </div>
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
      const el = document.getElementById('inventoryOverview');
      
      if (!inventory || !inventory.length) {
        el.innerHTML = '<div class="small">No inventory items</div>';
        return;
      }

      el.innerHTML = inventory.slice(0, 5).map(item => `
        <div style="padding:8px; border-bottom:1px solid #eee;">
          <div style="font-weight:600">${item.material || '—'}</div>
          <div class="small">${item.qty || 0} ${item.unit || 'kg'} • Value: ₱${Number(item.value || 0).toFixed(2)}</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
    }
  }

  // Load pricing
  async function loadPricing() {
    try {
      const res = await fetch('../../api/pricing_list.php?owner_id=<?php echo $userId; ?>');
      const pricing = await res.json();
      const el = document.getElementById('pricingList');
      
      if (!pricing || !pricing.length) {
        el.innerHTML = '<div class="small">No pricing set</div>';
        return;
      }

      el.innerHTML = pricing.slice(0, 5).map(price => `
        <div style="padding:8px; border-bottom:1px solid #eee;">
          <div style="font-weight:600">${price.material || '—'}</div>
          <div class="small">₱${Number(price.price_per_kg || 0).toFixed(2)} per kg</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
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
          <div style="font-weight:600">${tx.item || '—'}</div>
          <div class="small">₱${Number(tx.amount || 0).toFixed(2)} • ${tx.status || 'pending'}</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
    }
  }

  // Load all data
  loadTradeRequests();
  loadInventory();
  loadPricing();
  loadRecentTransactions();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
