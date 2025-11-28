<?php
// pages/vendors/transactions.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['vendor']);
include __DIR__ . '/../../includes/header.php';
?>
<div>
  <h2><i class="fa-solid fa-exchange-alt"></i> Vendor Transactions</h2>
  <div class="small">Track purchases from sellers and sales to junk shops</div>
  <div class="card" style="margin-top:16px;">
    <table style="width:100%;">
      <thead><tr><th>Date</th><th>Item</th><th>Type</th><th>Counterparty</th><th>Amount</th><th>Status</th></tr></thead>
      <tbody id="txBody"><tr><td colspan="6" class="small">Loading...</td></tr></tbody>
    </table>
  </div>
</div>
<script>
(async function(){
  try{
    const res = await fetch('../../api/transactions_list.php');
    const rows = await res.json();
    const tb = document.getElementById('txBody');
    tb.innerHTML = '';
    if(!rows.length){
      tb.innerHTML = '<tr><td colspan="6" class="small">No transactions yet.</td></tr>';
      return;
    }
    rows.forEach(r=>{
      const tr = document.createElement('tr');
      const type = r.buyer_id==<?php echo current_user_id();?>?'Purchase':'Sale';
      const counterparty = type==='Purchase'?r.seller:r.buyer;
      tr.innerHTML = `<td>${r.created_at}</td><td>${r.item||'—'}</td><td>${type}</td><td>${counterparty||'—'}</td><td>₱${Number(r.amount||0).toFixed(2)}</td><td>${r.status}</td>`;
      tb.appendChild(tr);
    });
  } catch(e){
    document.getElementById('txBody').innerHTML = '<tr><td colspan="6" class="small">Failed to load.</td></tr>';
  }
})();
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
