<?php
// includes/footer.php
?>
  </main>
</div>

<div id="notification" class="notif hidden"></div>
<footer>ReUseIt demo — local XAMPP build. Map base: Mamburao, Occidental Mindoro.</footer>

<script>
// small notification helper
function notify(msg, timeout=3500){
  const n = document.getElementById('notification');
  n.innerText = msg;
  n.classList.remove('hidden');
  setTimeout(()=>n.classList.add('hidden'), timeout);
}

// Notification system
(function(){
  const notificationBell = document.getElementById('notificationBell');
  const notificationDropdown = document.getElementById('notificationDropdown');
  const notificationBadge = document.getElementById('notificationBadge');
  const notificationList = document.getElementById('notificationList');
  const markAllReadBtn = document.getElementById('markAllReadBtn');

  if (!notificationBell) return;

  // Toggle dropdown
  notificationBell.addEventListener('click', (e) => {
    e.stopPropagation();
    const isVisible = notificationDropdown.style.display === 'block';
    notificationDropdown.style.display = isVisible ? 'none' : 'block';
    if (!isVisible) {
      loadNotifications();
    }
  });

  // Close dropdown when clicking outside
  document.addEventListener('click', (e) => {
    if (!notificationDropdown.contains(e.target) && e.target !== notificationBell) {
      notificationDropdown.style.display = 'none';
    }
  });

  // Load notifications
  async function loadNotifications() {
    try {
      const res = await fetch('../../api/notifications_list.php?unread_only=1');
      const notifications = await res.json();
      
      // Update badge
      const unreadCount = notifications.filter(n => n.read_status == 0).length;
      if (unreadCount > 0) {
        notificationBadge.style.display = 'block';
        notificationBadge.textContent = unreadCount > 9 ? '9+' : unreadCount;
      } else {
        notificationBadge.style.display = 'none';
      }

      // Load all notifications for dropdown
      const allRes = await fetch('../../api/notifications_list.php');
      const allNotifications = await allRes.json();

      if (!allNotifications || !allNotifications.length) {
        notificationList.innerHTML = '<div class="small" style="padding:12px; text-align:center;">No notifications</div>';
        return;
      }

      notificationList.innerHTML = allNotifications.slice(0, 10).map(notif => {
        const isUnread = notif.read_status == 0;
        return `
          <div style="padding:12px; border-bottom:1px solid #eee; ${isUnread ? 'background:#f0f7ff;' : ''}" 
               onclick="handleNotificationClick(${notif.id}, '${notif.link || ''}')">
            <div style="font-weight:${isUnread ? '600' : '400'}; margin-bottom:4px;">${notif.title || 'Notification'}</div>
            <div class="small">${notif.message || ''}</div>
            <div class="small" style="margin-top:4px; color:#666;">${notif.created_at || ''}</div>
          </div>
        `;
      }).join('');
    } catch(e) {
      console.error('Error loading notifications:', e);
      notificationList.innerHTML = '<div class="small" style="padding:12px; text-align:center;">Failed to load notifications</div>';
    }
  }

  // Mark all as read
  markAllReadBtn?.addEventListener('click', async () => {
    try {
      await fetch('../../api/notification_mark_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ mark_all: true })
      });
      loadNotifications();
    } catch(e) {
      console.error('Error marking notifications as read:', e);
    }
  });

  // Handle notification click
  window.handleNotificationClick = async function(notificationId, link) {
    // Mark as read
    try {
      await fetch('../../api/notification_mark_read.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ notification_id: notificationId })
      });
    } catch(e) {
      console.error('Error marking notification as read:', e);
    }

    // Navigate to link if provided
    if (link) {
      window.location.href = link;
    } else {
      notificationDropdown.style.display = 'none';
    }
  };

  // Load notifications on page load and refresh every 30 seconds
  loadNotifications();
  setInterval(loadNotifications, 30000);
})();
</script>

</body>
</html>
