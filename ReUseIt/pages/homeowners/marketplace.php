<?php
// pages/homeowners/marketplace.php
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
  <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
    <div>
      <h2><i class="fa-solid fa-store"></i> Marketplace</h2>
      <div class="small">Buy and sell recyclable materials</div>
    </div>
    <a href="<?php echo $base; ?>/pages/homeowners/waste_listing.php" class="btn">
      <i class="fa-solid fa-plus"></i> List Your Item
    </a>
  </div>

  <!-- Filters -->
  <div class="card" style="margin-bottom:16px;">
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px;">
      <div>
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
      </div>
      <div>
        <label>Max Price (₱)</label>
        <input type="number" id="filterPrice" placeholder="No limit" step="0.01" style="width:100%;" />
      </div>
      <div>
        <label>Search</label>
        <input type="text" id="filterSearch" placeholder="Search items..." style="width:100%;" />
      </div>
      <div style="display:flex; align-items:flex-end;">
        <button id="btnFilter" class="btn" style="width:100%;">
          <i class="fa-solid fa-filter"></i> Apply Filters
        </button>
      </div>
    </div>
  </div>

  <!-- Marketplace Items -->
  <div id="marketList" class="market-grid"></div>

  <!-- Purchase Modal -->
  <div id="purchaseModal" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center;">
    <div class="card" style="max-width:500px; width:90%; max-height:90vh; overflow-y:auto;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
        <h3 style="margin:0;">Purchase Item</h3>
        <button onclick="closePurchaseModal()" style="background:none; border:none; font-size:24px; cursor:pointer;">&times;</button>
      </div>
      <form id="purchaseForm">
        <input type="hidden" id="purchasePostId" />
        <div id="purchaseItemInfo" style="margin-bottom:16px; padding:12px; background:#f0f0f0; border-radius:4px;"></div>
        
        <label>Quantity</label>
        <input type="number" id="purchaseQuantity" step="0.01" min="0.01" required />
        
        <label style="margin-top:12px;">Proposed Price (₱) <span class="small">(optional, leave empty to use seller's price)</span></label>
        <input type="number" id="purchasePrice" step="0.01" min="0" />
        
        <label style="margin-top:12px;">Message to Seller</label>
        <textarea id="purchaseMessage" rows="3" placeholder="Add a message (optional)"></textarea>
        
        <input type="hidden" id="purchaseCsrf" value="<?php echo htmlspecialchars($__csrf ?? ''); ?>" />
        
        <div style="margin-top:16px; display:flex; gap:8px;">
          <button type="submit" class="btn" style="flex:1;">
            <i class="fa-solid fa-shopping-cart"></i> Send Purchase Request
          </button>
          <button type="button" class="btn alt" onclick="closePurchaseModal()" style="flex:1;">Cancel</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
(function(){
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  let currentItems = [];

  async function loadMarketplace(filters = {}) {
    try {
      const params = new URLSearchParams();
      if (filters.material) params.append('material', filters.material);
      if (filters.maxPrice) params.append('maxPrice', filters.maxPrice);

      const res = await fetch(`../../api/posts_list.php?${params.toString()}`);
      let items = await res.json();
      
      // Filter by search text
      if (filters.search) {
        const searchLower = filters.search.toLowerCase();
        items = items.filter(item => 
          (item.title || '').toLowerCase().includes(searchLower) ||
          (item.material || '').toLowerCase().includes(searchLower)
        );
      }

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
      el.innerHTML = '<div class="small">No items found. Try adjusting your filters.</div>';
      return;
    }

    items.forEach(item => {
      const card = document.createElement('div');
      card.className = 'item';
      const imageUrl = item.image ? `../../${item.image}` : '../../assets/images/default-profile.jpg';
      const isOwnItem = item.seller_id == <?php echo $userId; ?>;
      
      card.innerHTML = `
        <div style="position:relative;">
          ${item.image ? `<img src="${imageUrl}" alt="${item.title}" style="width:100%; height:150px; object-fit:cover; border-radius:8px 8px 0 0;" />` : ''}
          <div style="padding:12px;">
            <div style="font-weight:600; margin-bottom:4px;">${item.title || 'Untitled'}</div>
            <div class="small" style="margin-bottom:8px;">
              <i class="fa-solid fa-tag"></i> ${item.material || '—'}<br>
              <i class="fa-solid fa-weight"></i> ${item.qty || 0} ${item.unit || 'kg'}<br>
              ${item.condition_label ? `<i class="fa-solid fa-info-circle"></i> ${item.condition_label}<br>` : ''}
              <i class="fa-solid fa-user"></i> ${item.seller || 'Unknown'}
            </div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:12px;">
              <div>
                <div style="font-weight:700; font-size:1.2em;">₱${Number(item.price || 0).toFixed(2)}</div>
                <div class="small">per ${item.unit || 'kg'}</div>
              </div>
              ${isOwnItem ? 
                '<button class="btn alt" disabled>Your Item</button>' :
                `<button class="btn" onclick="openPurchaseModal(${item.id})">
                  <i class="fa-solid fa-shopping-cart"></i> Buy
                </button>`
              }
            </div>
          </div>
        </div>
      `;
      el.appendChild(card);
    });
  }

  window.openPurchaseModal = function(itemId) {
    const item = currentItems.find(i => i.id == itemId);
    if (!item) return;

    document.getElementById('purchasePostId').value = itemId;
    document.getElementById('purchaseItemInfo').innerHTML = `
      <strong>${item.title}</strong><br>
      <div class="small">
        Material: ${item.material || '—'}<br>
        Available: ${item.qty || 0} ${item.unit || 'kg'}<br>
        Price: ₱${Number(item.price || 0).toFixed(2)} per ${item.unit || 'kg'}<br>
        Seller: ${item.seller || 'Unknown'}
      </div>
    `;
    document.getElementById('purchaseQuantity').value = '';
    document.getElementById('purchaseQuantity').max = item.qty || 999999;
    document.getElementById('purchasePrice').value = '';
    document.getElementById('purchaseMessage').value = '';
    document.getElementById('purchaseModal').style.display = 'flex';
  };

  window.closePurchaseModal = function() {
    document.getElementById('purchaseModal').style.display = 'none';
  };

  document.getElementById('purchaseForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const postId = document.getElementById('purchasePostId').value;
    const quantity = parseFloat(document.getElementById('purchaseQuantity').value);
    const proposedPrice = document.getElementById('purchasePrice').value ? parseFloat(document.getElementById('purchasePrice').value) : null;
    const message = document.getElementById('purchaseMessage').value;

    if (!quantity || quantity <= 0) {
      alert('Please enter a valid quantity');
      return;
    }

    try {
      const res = await fetch('../../api/purchase_request_create.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          post_id: postId,
          quantity: quantity,
          proposed_price: proposedPrice,
          message: message,
          csrf: csrf
        })
      });

      const result = await res.json();
      if (result.ok) {
        alert('Purchase request sent successfully!');
        closePurchaseModal();
        // Optionally reload marketplace
      } else {
        alert(result.error || 'Failed to send purchase request');
      }
    } catch(err) {
      console.error(err);
      alert('Failed to send purchase request');
    }
  });

  document.getElementById('btnFilter').addEventListener('click', () => {
    loadMarketplace({
      material: document.getElementById('filterMaterial').value,
      maxPrice: document.getElementById('filterPrice').value || null,
      search: document.getElementById('filterSearch').value.trim()
    });
  });

  // Load on page load
  loadMarketplace();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
