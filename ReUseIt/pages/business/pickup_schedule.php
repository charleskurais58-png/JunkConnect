<?php
// pages/business/pickup_schedule.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['business']);
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-calendar"></i> Schedule Pickup</h2>
  <div class="small">Schedule regular or one-time pickups for your bulk waste</div>

  <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:16px;">
    <div class="card">
      <h3 style="margin-top:0;">Schedule New Pickup</h3>
      <form id="scheduleForm">
        <label>Select Transaction</label>
        <select id="transactionSelect" required>
          <option value="">COD</option>
        </select>
        
        <label style="margin-top:12px;">Scheduled Date & Time *</label>
        <input type="datetime-local" id="scheduledDate" required />
        
        <label style="margin-top:12px;">Pickup Address *</label>
        <textarea id="pickupAddress" rows="3" required placeholder="Enter your business address"></textarea>
        
        <label style="margin-top:12px;">Contact Phone *</label>
        <input type="tel" id="contactPhone" required />
        
        <label style="margin-top:12px;">Notes</label>
        <textarea id="notes" rows="2" placeholder="Additional instructions..."></textarea>
        
        <input type="hidden" id="csrfField" />
        <button type="submit" class="btn" style="width:100%; margin-top:16px;">
          <i class="fa-solid fa-calendar-check"></i> Schedule Pickup
        </button>
      </form>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Scheduled Pickups</h3>
      <div id="schedulesList" style="max-height:500px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  document.getElementById('csrfField').value = csrf;

  async function loadTransactions() {
    try {
      const res = await fetch('../../api/transactions_list.php');
      const transactions = await res.json();
      const select = document.getElementById('transactionSelect');
      const pending = transactions.filter(t => t.status === 'accepted' && t.seller_id == <?php echo $userId; ?>);
      select.innerHTML = '<option value="">Select a transaction...</option>' + 
        pending.map(t => `<option value="${t.id}">${t.item || 'Item'} - ₱${Number(t.amount || 0).toFixed(2)}</option>`).join('');
    } catch(e) {
      console.error(e);
    }
  }

  async function loadSchedules() {
    try {
      const res = await fetch('../../api/pickup_schedules_list.php?user_id=<?php echo $userId; ?>');
      const schedules = await res.json();
      const el = document.getElementById('schedulesList');
      if (!schedules || !schedules.length) {
        el.innerHTML = '<div class="small">No scheduled pickups</div>';
        return;
      }
      el.innerHTML = schedules.map(s => `
        <div style="padding:12px; border:1px solid #ddd; border-radius:8px; margin-bottom:8px;">
          <div style="font-weight:600;">${s.scheduled_date || '—'}</div>
          <div class="small">Status: ${s.status || 'scheduled'}<br>Buyer: ${s.buyer_name || '—'}</div>
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
    }
  }

  document.getElementById('scheduleForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    // Implementation would go here - create pickup schedule API endpoint needed
    alert('Pickup scheduling feature - API endpoint needed');
  });

  loadTransactions();
  loadSchedules();
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

