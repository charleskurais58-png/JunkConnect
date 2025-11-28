<?php
// pages/homeowners/transactions.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
if (empty($_SESSION['user'])) {
    $base = compute_base_url();
    header("Location: {$base}/index.php?action=login");
    exit;
}
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-exchange-alt"></i> Transactions & Purchase Requests</h2>
  <div class="small">Track your sales, purchases, and trade requests</div>

  <div style="margin-top:16px; display:flex; gap:8px; border-bottom:2px solid #ddd;">
    <button class="tab-btn active" data-tab="transactions">Transactions</button>
    <button class="tab-btn" data-tab="purchases">Purchase Requests</button>
    <button class="tab-btn" data-tab="history">History</button>
  </div>

  <!-- Transactions Tab -->
  <div id="tab-transactions" class="tab-content" style="display:block;">
    <div class="card" style="margin-top:16px;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong>Your Transactions</strong>
        <select id="filterStatus" style="padding:4px 8px;">
          <option value="">All Status</option>
          <option value="pending">Pending</option>
          <option value="accepted">Accepted</option>
          <option value="collected">Collected</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </div>
      <div style="overflow-x:auto;">
        <table style="width:100%;">
          <thead>
            <tr>
              <th>Date</th>
              <th>Item</th>
              <th>Type</th>
              <th>Counterparty</th>
              <th>Amount</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody id="transactionsBody">
            <tr><td colspan="7" class="small">Loading...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Purchase Requests Tab -->
  <div id="tab-purchases" class="tab-content" style="display:none;">
    <div class="card" style="margin-top:16px;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <strong>Purchase Requests</strong>
        <select id="filterPurchaseStatus" style="padding:4px 8px;">
          <option value="all">All</option>
          <option value="sent">Sent</option>
          <option value="received">Received</option>
        </select>
      </div>
      <div id="purchaseRequestsList" style="max-height:600px; overflow-y:auto;">
        <div class="small">Loading...</div>
      </div>
    </div>
  </div>

  <!-- History Tab -->
  <div id="tab-history" class="tab-content" style="display:none;">
    <div class="card" style="margin-top:16px;">
      <strong>Transaction History</strong>
      <div style="margin-top:12px;">
        <div id="historyStats" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:12px; margin-bottom:16px;"></div>
        <div style="overflow-x:auto;">
          <table style="width:100%;">
            <thead>
              <tr>
                <th>Date</th>
                <th>Item</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody id="historyBody">
              <tr><td colspan="5" class="small">Loading...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  // Tab switching
  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
      btn.classList.add('active');
      document.getElementById('tab-' + btn.dataset.tab).style.display = 'block';
      
      if (btn.dataset.tab === 'transactions') loadTransactions();
      else if (btn.dataset.tab === 'purchases') loadPurchaseRequests();
      else if (btn.dataset.tab === 'history') loadHistory();
    });
  });

  // Load transactions
  async function loadTransactions() {
    try {
      const res = await fetch('../../api/transactions_list.php');
      const transactions = await res.json();
      const statusFilter = document.getElementById('filterStatus').value;
      
      let filtered = transactions;
      if (statusFilter) {
        filtered = transactions.filter(t => t.status === statusFilter);
      }

      const tbody = document.getElementById('transactionsBody');
      if (!filtered || !filtered.length) {
        tbody.innerHTML = '<tr><td colspan="7" class="small">No transactions found</td></tr>';
        return;
      }

      tbody.innerHTML = filtered.map(tx => {
        const isSeller = tx.seller_id == <?php echo $userId; ?>;
        const counterparty = isSeller ? tx.buyer : tx.seller;
        const type = isSeller ? 'Sale' : 'Purchase';
        
        return `
          <tr>
            <td>${tx.created_at || '—'}</td>
            <td>${tx.item || '—'}</td>
            <td><span class="badge ${type.toLowerCase()}">${type}</span></td>
            <td>${counterparty || '—'}</td>
            <td>₱${Number(tx.amount || 0).toFixed(2)}</td>
            <td><span class="badge ${tx.status}">${tx.status || 'pending'}</span></td>
            <td>
              ${tx.status === 'accepted' && isSeller ? 
                `<button class="btn small" onclick="updateStatus(${tx.id}, 'collected')">Mark Collected</button>` :
                tx.status === 'collected' ? 
                `<button class="btn small" onclick="updateStatus(${tx.id}, 'completed')">Complete</button>` :
                ''
              }
            </td>
          </tr>
        `;
      }).join('');
    } catch(e) {
      console.error(e);
      document.getElementById('transactionsBody').innerHTML = '<tr><td colspan="7" class="small">Failed to load transactions</td></tr>';
    }
  }

  // Load purchase requests
  async function loadPurchaseRequests() {
    try {
      const typeFilter = document.getElementById('filterPurchaseStatus').value;
      const type = typeFilter === 'sent' ? 'sent' : (typeFilter === 'received' ? 'received' : 'all');
      
      const res = await fetch(`../../api/purchase_requests_list.php?type=${type}`);
      const requests = await res.json();
      const el = document.getElementById('purchaseRequestsList');

      if (!requests || !requests.length) {
        el.innerHTML = '<div class="small">No purchase requests found</div>';
        return;
      }

      el.innerHTML = requests.map(req => {
        const isReceived = req.seller_id == <?php echo $userId; ?>;
        const otherParty = isReceived ? req.buyer_name : req.seller_name;
        
        return `
          <div style="padding:16px; border:1px solid #ddd; border-radius:8px; margin-bottom:12px;">
            <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:12px;">
              <div>
                <div style="font-weight:600; margin-bottom:4px;">${req.item_title || 'Item'}</div>
                <div class="small">
                  ${req.material || '—'} • ${req.quantity || 0} ${req.unit || 'kg'}<br>
                  ${isReceived ? 'From' : 'To'}: ${otherParty || 'Unknown'}<br>
                  Date: ${req.created_at || '—'}
                </div>
              </div>
              <span class="badge ${req.status}">${req.status || 'pending'}</span>
            </div>
            <div style="margin-bottom:12px;">
              <strong>Proposed Price:</strong> ₱${Number(req.proposed_price || 0).toFixed(2)}<br>
              ${req.message ? `<div class="small" style="margin-top:4px;"><strong>Message:</strong> ${req.message}</div>` : ''}
            </div>
            <div style="display:flex; gap:8px;">
              ${isReceived && req.status === 'pending' ? `
                <button class="btn small" onclick="updatePurchaseRequest(${req.id}, 'accept')">Accept</button>
                <button class="btn alt small" onclick="updatePurchaseRequest(${req.id}, 'reject')">Reject</button>
              ` : ''}
              ${!isReceived && req.status === 'pending' ? `
                <button class="btn alt small" onclick="updatePurchaseRequest(${req.id}, 'cancel')">Cancel</button>
              ` : ''}
              <a href="chat.php?user_id=${isReceived ? req.buyer_id : req.seller_id}" class="btn alt small">
                <i class="fa-solid fa-comments"></i> Contact
              </a>
            </div>
          </div>
        `;
      }).join('');
    } catch(e) {
      console.error(e);
      document.getElementById('purchaseRequestsList').innerHTML = '<div class="small">Failed to load purchase requests</div>';
    }
  }

  // Load history
  async function loadHistory() {
    try {
      const res = await fetch('../../api/transactions_list.php');
      const transactions = await res.json();
      
      const completed = transactions.filter(t => t.status === 'completed');
      const totalEarnings = completed.reduce((sum, t) => {
        return sum + (t.seller_id == <?php echo $userId; ?> ? Number(t.amount || 0) : 0);
      }, 0);
      const totalSpent = completed.reduce((sum, t) => {
        return sum + (t.buyer_id == <?php echo $userId; ?> ? Number(t.amount || 0) : 0);
      }, 0);

      document.getElementById('historyStats').innerHTML = `
        <div class="card stat">
          <div class="small">Total Completed</div>
          <div style="font-weight:700">${completed.length}</div>
        </div>
        <div class="card stat">
          <div class="small">Total Earnings</div>
          <div style="font-weight:700">₱${totalEarnings.toFixed(2)}</div>
        </div>
        <div class="card stat">
          <div class="small">Total Spent</div>
          <div style="font-weight:700">₱${totalSpent.toFixed(2)}</div>
        </div>
      `;

      const tbody = document.getElementById('historyBody');
      const history = transactions.filter(t => t.status === 'completed' || t.status === 'cancelled');
      
      if (!history.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="small">No history yet</td></tr>';
        return;
      }

      tbody.innerHTML = history.map(tx => {
        const isSeller = tx.seller_id == <?php echo $userId; ?>;
        const type = isSeller ? 'Sale' : 'Purchase';
        
        return `
          <tr>
            <td>${tx.created_at || '—'}</td>
            <td>${tx.item || '—'}</td>
            <td><span class="badge ${type.toLowerCase()}">${type}</span></td>
            <td>₱${Number(tx.amount || 0).toFixed(2)}</td>
            <td><span class="badge ${tx.status}">${tx.status}</span></td>
          </tr>
        `;
      }).join('');
    } catch(e) {
      console.error(e);
    }
  }

  // Update transaction status
  window.updateStatus = async function(transactionId, newStatus) {
    if (!confirm(`Are you sure you want to mark this transaction as "${newStatus}"?`)) return;

    try {
      const res = await fetch('../../api/transaction_update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          transaction_id: transactionId,
          status: newStatus,
          csrf: csrf
        })
      });

      const result = await res.json();
      if (result.ok) {
        alert('Status updated successfully!');
        loadTransactions();
      } else {
        alert(result.error || 'Failed to update status');
      }
    } catch(err) {
      console.error(err);
      alert('Failed to update status');
    }
  };

  // Update purchase request
  window.updatePurchaseRequest = async function(requestId, action) {
    const actionText = action === 'accept' ? 'accept' : action === 'reject' ? 'reject' : 'cancel';
    if (!confirm(`Are you sure you want to ${actionText} this purchase request?`)) return;

    try {
      const res = await fetch('../../api/purchase_request_update.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          request_id: requestId,
          action: action,
          csrf: csrf
        })
      });

      const result = await res.json();
      if (result.ok) {
        alert(`Purchase request ${actionText}ed successfully!`);
        loadPurchaseRequests();
        loadTransactions();
      } else {
        alert(result.error || 'Failed to update request');
      }
    } catch(err) {
      console.error(err);
      alert('Failed to update request');
    }
  };

  // Filter handlers
  document.getElementById('filterStatus')?.addEventListener('change', loadTransactions);
  document.getElementById('filterPurchaseStatus')?.addEventListener('change', loadPurchaseRequests);

  // Initial load
  loadTransactions();
})();
</script>

<style>
.tab-btn {
  padding: 8px 16px;
  background: none;
  border: none;
  border-bottom: 2px solid transparent;
  cursor: pointer;
  font-weight: 500;
}
.tab-btn.active {
  border-bottom-color: var(--green, #2f7a3a);
  color: var(--green, #2f7a3a);
}
.tab-content {
  display: none;
}
.badge {
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 0.85em;
  font-weight: 600;
}
.badge.pending { background: #fff3cd; color: #856404; }
.badge.accepted { background: #d1ecf1; color: #0c5460; }
.badge.collected { background: #d4edda; color: #155724; }
.badge.completed { background: #d4edda; color: #155724; }
.badge.cancelled { background: #f8d7da; color: #721c24; }
.badge.rejected { background: #f8d7da; color: #721c24; }
.badge.sale { background: #cfe2ff; color: #084298; }
.badge.purchase { background: #fff3cd; color: #856404; }
</style>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
