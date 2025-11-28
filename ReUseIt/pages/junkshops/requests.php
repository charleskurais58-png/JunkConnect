<?php
// pages/junkshops/requests.php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['junkshop']);
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2><i class="fa-solid fa-inbox"></i> Trade / Purchase Requests</h2>
  <div class="small">Manage incoming trade requests from homeowners, businesses, and vendors</div>

  <div style="margin-top:16px; display:flex; gap:8px; border-bottom:2px solid #ddd;">
    <button class="tab-btn active" data-tab="pending">Pending</button>
    <button class="tab-btn" data-tab="accepted">Accepted</button>
    <button class="tab-btn" data-tab="rejected">Rejected</button>
    <button class="tab-btn" data-tab="all">All</button>
  </div>

  <div id="tab-pending" class="tab-content" style="display:block;">
    <div class="card" style="margin-top:16px;">
      <div id="requestsList">
        <div class="small">Loading...</div>
      </div>
    </div>
  </div>

  <div id="tab-accepted" class="tab-content" style="display:none;">
    <div class="card" style="margin-top:16px;">
      <div id="acceptedList">
        <div class="small">Loading...</div>
      </div>
    </div>
  </div>

  <div id="tab-rejected" class="tab-content" style="display:none;">
    <div class="card" style="margin-top:16px;">
      <div id="rejectedList">
        <div class="small">Loading...</div>
      </div>
    </div>
  </div>

  <div id="tab-all" class="tab-content" style="display:none;">
    <div class="card" style="margin-top:16px;">
      <div id="allList">
        <div class="small">Loading...</div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
      document.querySelectorAll('.tab-content').forEach(c => c.style.display = 'none');
      btn.classList.add('active');
      document.getElementById('tab-' + btn.dataset.tab).style.display = 'block';
      loadRequests(btn.dataset.tab);
    });
  });

  async function loadRequests(status) {
    try {
      const type = status === 'all' ? 'all' : 'received';
      const res = await fetch(`../../api/purchase_requests_list.php?type=${type}`);
      const requests = await res.json();
      
      let filtered = requests;
      if (status !== 'all') {
        filtered = requests.filter(r => r.status === status);
      }

      const el = document.getElementById(status === 'all' ? 'allList' : status + 'List');
      
      if (!filtered || !filtered.length) {
        el.innerHTML = '<div class="small">No requests found</div>';
        return;
      }

      el.innerHTML = filtered.map(req => `
        <div style="padding:16px; border:1px solid #ddd; border-radius:8px; margin-bottom:12px;">
          <div style="display:flex; justify-content:space-between; align-items:start; margin-bottom:12px;">
            <div>
              <div style="font-weight:600; margin-bottom:4px;">${req.item_title || 'Item'}</div>
              <div class="small">
                From: ${req.buyer_name || 'Unknown'}<br>
                Material: ${req.material || '—'}<br>
                Quantity: ${req.quantity || 0} ${req.unit || 'kg'}<br>
                Proposed Price: ₱${Number(req.proposed_price || 0).toFixed(2)}<br>
                ${req.message ? `Message: ${req.message}<br>` : ''}
                Date: ${req.created_at || '—'}
              </div>
            </div>
            <span class="badge ${req.status}">${req.status || 'pending'}</span>
          </div>
          ${req.status === 'pending' ? `
            <div style="display:flex; gap:8px;">
              <button class="btn small" onclick="updateRequest(${req.id}, 'accept')">Accept</button>
              <button class="btn alt small" onclick="updateRequest(${req.id}, 'reject')">Reject</button>
              <a href="chat.php?user_id=${req.buyer_id}" class="btn alt small">
                <i class="fa-solid fa-comments"></i> Contact
              </a>
            </div>
          ` : ''}
        </div>
      `).join('');
    } catch(e) {
      console.error(e);
    }
  }

  window.updateRequest = async function(requestId, action) {
    if (!confirm(`Are you sure you want to ${action} this request?`)) return;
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
        alert(`Request ${action}ed successfully!`);
        loadRequests('pending');
      } else {
        alert(result.error || 'Failed to update request');
      }
    } catch(err) {
      console.error(err);
      alert('Failed to update request');
    }
  };

  loadRequests('pending');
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
.badge {
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 0.85em;
  font-weight: 600;
}
.badge.pending { background: #fff3cd; color: #856404; }
.badge.accepted { background: #d1ecf1; color: #0c5460; }
.badge.rejected { background: #f8d7da; color: #721c24; }
</style>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

