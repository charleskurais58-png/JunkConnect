<?php
// pages/homeowners/dashboard.php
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

// Get user stats
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT p.id) as total_items,
        COALESCE(SUM(CASE WHEN t.status = 'completed' THEN t.amount ELSE 0 END), 0) as total_earnings,
        COALESCE(SUM(CASE WHEN t.status = 'completed' THEN p.qty ELSE 0 END), 0) as total_waste_sold,
        COUNT(CASE WHEN t.status = 'pending' THEN 1 END) as pending_trades
    FROM posts p
    LEFT JOIN transactions t ON t.item_id = p.id AND t.seller_id = :user_id
    WHERE p.owner_id = :user_id
");
$stmt->execute(['user_id' => $userId]);
$stats = $stmt->fetch();
?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
  <div>
    <h2>Homeowner Dashboard</h2>
    <div class="small">Welcome back, <?php echo htmlspecialchars($_SESSION['user']['name']); ?>!</div>
  </div>
  <div style="display:flex; gap:10px; align-items:center;">
    <div class="card stat">
      <div class="small">Available Items</div>
      <div id="statItems" style="font-weight:700"><?php echo $stats['total_items'] ?? 0; ?></div>
    </div>
    <div class="card stat">
      <div class="small">Pending Trades</div>
      <div id="statPending" style="font-weight:700"><?php echo $stats['pending_trades'] ?? 0; ?></div>
    </div>
    <div class="card stat">
      <div class="small">Total Waste Sold</div>
      <div id="statTotal" style="font-weight:700"><?php echo number_format($stats['total_waste_sold'] ?? 0, 2); ?> kg</div>
    </div>
    <div class="card stat">
      <div class="small">Total Earnings</div>
      <div id="statEarn" style="font-weight:700">₱<?php echo number_format($stats['total_earnings'] ?? 0, 2); ?></div>
    </div>
  </div>
</div>

<div style="display:grid; grid-template-columns:1fr 400px; gap:12px; margin-top:12px;">
  <div>
    <!-- Available Waste Items -->
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-list"></i> Your Available Waste Items</strong>
        <a href="<?php echo $base; ?>/pages/homeowners/waste_listing.php" class="btn alt"><i class="fa-solid fa-plus"></i> Add Item</a>
      </div>
      <div id="wasteItemsList" style="max-height:300px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card" style="margin-top:12px;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-exchange-alt"></i> Recent Transactions</strong>
        <a href="<?php echo $base; ?>/pages/homeowners/transactions.php" class="btn alt small">View All</a>
      </div>
      <div id="recentTransactions" style="max-height:250px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>

    <!-- Notifications -->
    <div class="card" style="margin-top:12px;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-bell"></i> Notifications</strong>
        <button id="btnMarkAllRead" class="btn alt small">Mark All Read</button>
      </div>
      <div id="notificationsList" style="max-height:200px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>
  </div>

  <div>
    <!-- Nearby Junkshops Map -->
    <div class="card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong><i class="fa-solid fa-map"></i> Nearby Junkshops</strong>
        <a href="<?php echo $base; ?>/pages/homeowners/junkshop_finder.php" class="btn alt small">View Map</a>
      </div>
      <div id="miniMap" class="map-wrap" style="height:250px;"></div>
      <div style="margin-top:8px;">
        <label class="small">Filter by Material:</label>
        <select id="filterMaterial" style="width:100%; margin-top:4px;">
          <option value="">All Materials</option>
          <option value="Plastic">Plastic</option>
          <option value="Aluminum">Aluminum</option>
          <option value="Glass">Glass</option>
          <option value="Paper">Paper</option>
          <option value="Electronics">Electronics</option>
        </select>
      </div>
    </div>

    <!-- Quick Actions -->
    <div class="card" style="margin-top:12px;">
      <strong><i class="fa-solid fa-bolt"></i> Quick Actions</strong>
      <div style="display:flex; flex-direction:column; gap:8px; margin-top:12px;">
        <a href="<?php echo $base; ?>/pages/homeowners/marketplace.php" class="btn"><i class="fa-solid fa-store"></i> Browse Marketplace</a>
        <a href="<?php echo $base; ?>/pages/homeowners/waste_listing.php" class="btn alt"><i class="fa-solid fa-plus-circle"></i> List New Item</a>
        <a href="<?php echo $base; ?>/pages/homeowners/junkshop_finder.php" class="btn alt"><i class="fa-solid fa-search"></i> Find Junkshops</a>
        <a href="<?php echo $base; ?>/pages/homeowners/transactions.php" class="btn alt"><i class="fa-solid fa-history"></i> View History</a>
      </div>
    </div>

    <!-- AI Assistant -->
    <div class="card" style="margin-top:12px;">
      <strong><i class="fa-solid fa-robot"></i> AI Assistant</strong>
      <div class="small">Auto-category & price suggestion</div>
      <div style="margin-top:8px;">
        <label>Item description</label>
        <input id="aiDesc" placeholder="e.g., 10kg PET bottles, clean" />
        <div style="display:flex; gap:8px; margin-top:8px;">
          <button id="btnSuggest" class="btn">Suggest Price</button>
          <button id="btnCategorize" class="btn alt">Categorize</button>
        </div>
        <div id="aiResult" style="margin-top:10px; padding:8px; background:#f0f0f0; border-radius:4px; min-height:40px;" class="small"></div>
      </div>
    </div>
  </div>
</div>

<script src="<?php echo $base; ?>/assets/js/map.js"></script>
<script>
(function(){
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const baseUrl = '<?php echo $base; ?>';

  // Load waste items
  async function loadWasteItems() {
    try {
      const res = await fetch('../../api/posts_list.php?owner_only=1');
      const items = await res.json();
      const el = document.getElementById('wasteItemsList');
      
      if (!items || !items.length) {
        el.innerHTML = '<div class="small">No items listed yet. <a href="waste_listing.php">Add your first item</a></div>';
        return;
      }

      el.innerHTML = items.slice(0, 5).map(item => `
        <div style="padding:8px; border-bottom:1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
          <div>
            <div style="font-weight:600">${item.title || 'Untitled'}</div>
            <div class="small">${item.material || '—'} • ${item.qty || 0} ${item.unit || 'kg'} • ₱${Number(item.price || 0).toFixed(2)}</div>
          </div>
          <div>
            <span class="badge ${item.status || 'active'}">${item.status || 'Active'}</span>
          </div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
      document.getElementById('wasteItemsList').innerHTML = '<div class="small">Failed to load items</div>';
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
              <div class="small">${tx.buyer || tx.seller || '—'} • ${tx.created_at || ''}</div>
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
      document.getElementById('recentTransactions').innerHTML = '<div class="small">Failed to load transactions</div>';
    }
  }

  // Load notifications
  async function loadNotifications() {
    try {
      const res = await fetch('../../api/notifications_list.php?unread_only=1');
      const notifications = await res.json();
      const el = document.getElementById('notificationsList');
      
      if (!notifications || !notifications.length) {
        el.innerHTML = '<div class="small">No new notifications</div>';
        return;
      }

      el.innerHTML = notifications.slice(0, 5).map(notif => `
        <div style="padding:8px; border-bottom:1px solid #eee; ${notif.read_status == 0 ? 'background:#f0f7ff;' : ''}">
          <div style="font-weight:600">${notif.title || 'Notification'}</div>
          <div class="small">${notif.message || ''}</div>
          <div class="small" style="margin-top:4px; color:#666;">${notif.created_at || ''}</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
      document.getElementById('notificationsList').innerHTML = '<div class="small">Failed to load notifications</div>';
    }
  }

  // Mark all notifications as read
  document.getElementById('btnMarkAllRead')?.addEventListener('click', async () => {
    try {
      await fetch('../../api/notification_mark_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ mark_all: true })
      });
      loadNotifications();
    } catch(e) {
      console.error(e);
    }
  });

  // Initialize map centered on Mamburao
  if (window.MapUtils) {
    window.MapUtils.init('miniMap', { 
      center: [13.2833, 120.4667], // Mamburao, Occidental Mindoro
      zoom: 12,
      getUserLocation: true
    });
    window.MapUtils.loadJunkshops({});
    
    document.getElementById('filterMaterial')?.addEventListener('change', (e) => {
      window.MapUtils.loadJunkshops({ material: e.target.value });
    });
  }

  // AI helpers
  function aiCategory(text) {
    const t = text.toLowerCase();
    if(t.includes('pet') || t.includes('bottle')) return 'Plastic (PET)';
    if(t.includes('aluminum') || t.includes('can')) return 'Aluminum';
    if(t.includes('glass')) return 'Glass';
    if(t.includes('paper') || t.includes('cardboard')) return 'Paper';
    if(t.includes('phone') || t.includes('electr')) return 'Electronics';
    return 'Misc';
  }

  function aiSuggestPrice(text) {
    const mat = aiCategory(text);
    const base = { 'Plastic (PET)':15,'Aluminum':80,'Glass':12,'Paper':8,'Electronics':120,'Misc':10 }[mat] || 10;
    let factor = 1;
    if(text.toLowerCase().includes('clean')) factor = 1.1;
    if(text.toLowerCase().includes('dirty') || text.toLowerCase().includes('damaged')) factor = 0.8;
    const qtyMatch = (text.match(/(\d+)\s?kg/) || [])[1] || 1;
    return (base * factor * Number(qtyMatch)).toFixed(2);
  }

  document.getElementById('btnCategorize')?.addEventListener('click', () => {
    const desc = document.getElementById('aiDesc').value || '';
    document.getElementById('aiResult').innerText = 'Category: ' + aiCategory(desc);
  });

  document.getElementById('btnSuggest')?.addEventListener('click', () => {
    const desc = document.getElementById('aiDesc').value || '';
    document.getElementById('aiResult').innerHTML = `
      <strong>Category:</strong> ${aiCategory(desc)}<br>
      <strong>Suggested Price:</strong> ₱${aiSuggestPrice(desc)} per kg
    `;
  });

  // Load all data
  loadWasteItems();
  loadRecentTransactions();
  loadNotifications();

  // Refresh notifications every 30 seconds
  setInterval(loadNotifications, 30000);
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
