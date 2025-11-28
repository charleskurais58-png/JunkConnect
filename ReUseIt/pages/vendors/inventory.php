<?php
// pages/vendors/inventory.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['vendor']);
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-boxes"></i> Inventory Management</h2>
  <div class="small">Track your collected items</div>

  <div style="display:flex; justify-content:space-between; align-items:center; margin-top:16px;">
    <div class="card" style="flex:1; margin-right:12px;">
      <strong>Add to Inventory</strong>
      <form id="inventoryForm" style="margin-top:12px;">
        <label>Material Type *</label>
        <select id="material" required>
          <option value="">Select...</option>
          <option value="Plastic">Plastic</option>
          <option value="Aluminum">Aluminum</option>
          <option value="Glass">Glass</option>
          <option value="Paper">Paper</option>
          <option value="Electronics">Electronics</option>
          <option value="Metal">Metal</option>
        </select>
        
        <div style="display:grid; grid-template-columns:1fr 100px; gap:12px; margin-top:12px;">
          <div>
            <label>Quantity *</label>
            <input type="number" id="qty" step="0.01" min="0.01" required />
          </div>
          <div>
            <label>Unit</label>
            <select id="unit">
              <option value="kg">kg</option>
              <option value="pieces">pieces</option>
            </select>
          </div>
        </div>
        
        <label style="margin-top:12px;">Estimated Value (₱)</label>
        <input type="number" id="value" step="0.01" min="0" />
        
        <input type="hidden" id="csrfField" />
        <button type="submit" class="btn" style="width:100%; margin-top:12px;">
          <i class="fa-solid fa-plus"></i> Add to Inventory
        </button>
      </form>
    </div>
  </div>

  <div class="card" style="margin-top:16px;">
    <strong>Current Inventory</strong>
    <div id="inventoryList" style="margin-top:12px;">
      <div class="small">Loading...</div>
    </div>
  </div>
</div>

<script>
(function(){
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  document.getElementById('csrfField').value = csrf;

  async function loadInventory() {
    try {
      const res = await fetch('../../api/inventory_list.php?owner_id=<?php echo $userId; ?>');
      const inventory = await res.json();
      const el = document.getElementById('inventoryList');
      
      if (!inventory || !inventory.length) {
        el.innerHTML = '<div class="small">No items in inventory</div>';
        return;
      }

      el.innerHTML = `
        <table style="width:100%;">
          <thead>
            <tr>
              <th>Material</th>
              <th>Quantity</th>
              <th>Value</th>
              <th>Updated</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            ${inventory.map(item => `
              <tr>
                <td>${item.material || '—'}</td>
                <td>${item.qty || 0} ${item.unit || 'kg'}</td>
                <td>₱${Number(item.value || 0).toFixed(2)}</td>
                <td>${item.updated_at || '—'}</td>
                <td>
                  <button class="btn small" onclick="sellToJunkshop(${item.id})">Sell to Junkshop</button>
                </td>
              </tr>
            `).join('')}
          </tbody>
        </table>
      `;
    } catch(e) {
      console.error(e);
    }
  }

  window.sellToJunkshop = function(itemId) {
    window.location.href = `marketplace.php?action=sell&item_id=${itemId}`;
  };

  document.getElementById('inventoryForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    // API endpoint needed for inventory creation
    alert('Inventory management - API endpoint needed');
  });

  loadInventory();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

