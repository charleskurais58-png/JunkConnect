<?php
// pages/business/marketplace.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['business']);
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <div>
      <h2><i class="fa-solid fa-store"></i> Business Marketplace</h2>
      <div class="small">Buy and sell bulk recyclable materials</div>
    </div>
    <a href="<?php echo $base; ?>/pages/business/waste_listing.php" class="btn">
      <i class="fa-solid fa-plus"></i> List Bulk Item
    </a>
  </div>

  <div class="card" style="margin-bottom:16px;">
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
      <div>
        <label>Material Type</label>
        <select id="filterMaterial" style="width:100%;">
          <option value="">All Materials</option>
          <option value="Cardboard">Cardboard</option>
          <option value="Plastic">Plastic</option>
          <option value="Aluminum">Aluminum</option>
          <option value="Glass">Glass</option>
          <option value="Paper">Paper</option>
        </select>
      </div>
      <div>
        <label>Max Price (₱)</label>
        <input type="number" id="filterPrice" placeholder="No limit" step="0.01" style="width:100%;" />
      </div>
      <div style="display:flex; align-items:flex-end;">
        <button id="btnFilter" class="btn" style="width:100%;">
          <i class="fa-solid fa-filter"></i> Apply Filters
        </button>
      </div>
    </div>
  </div>

  <div id="marketList" class="market-grid"></div>
</div>

<script>
(function(){
  let currentItems = [];
  async function loadMarketplace(filters = {}) {
    try {
      const params = new URLSearchParams();
      if (filters.material) params.append('material', filters.material);
      if (filters.maxPrice) params.append('maxPrice', filters.maxPrice);
      const res = await fetch(`../../api/posts_list.php?${params.toString()}`);
      let items = await res.json();
      currentItems = items;
      renderMarketplace(items);
    } catch(e) {
      console.error('Error loading marketplace:', e);
      document.getElementById('marketList').innerHTML = '<div class="small">Failed to load marketplace items</div>';
    }
  }

  function renderMarketplace(items) {
    const el = document.getElementById('marketList');
    el.innerHTML = '';
    if (!items || !items.length) {
      el.innerHTML = '<div class="small">No items found</div>';
      return;
    }
    items.forEach(item => {
      const card = document.createElement('div');
      card.className = 'item';
      const isOwnItem = item.seller_id == <?php echo $userId; ?>;
      card.innerHTML = `
        <div style="padding:12px;">
          <div style="font-weight:600; margin-bottom:4px;">${item.title || 'Untitled'}</div>
          <div class="small" style="margin-bottom:8px;">
            ${item.material || '—'} • ${item.qty || 0} ${item.unit || 'kg'}<br>
            Seller: ${item.seller || 'Unknown'}
          </div>
          <div style="display:flex; justify-content:space-between; align-items:center; margin-top:12px;">
            <div style="font-weight:700;">₱${Number(item.price || 0).toFixed(2)}</div>
            ${isOwnItem ? 
              '<button class="btn alt" disabled>Your Item</button>' :
              '<button class="btn" onclick="window.location.href=\'transactions.php?action=purchase&item_id=' + item.id + '\'">Purchase</button>'
            }
          </div>
        </div>
      `;
      el.appendChild(card);
    });
  }

  document.getElementById('btnFilter').addEventListener('click', () => {
    loadMarketplace({
      material: document.getElementById('filterMaterial').value,
      maxPrice: document.getElementById('filterPrice').value || null
    });
  });

  loadMarketplace();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
