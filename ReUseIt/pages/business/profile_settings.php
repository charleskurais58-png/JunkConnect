<?php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['business']);
$userId = current_user_id();
include __DIR__ . '/../../includes/header.php';

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();
?>
<div>
  <h2><i class="fa-solid fa-building"></i> Business Profile Settings</h2>
  <div class="small">Update your business information</div>
  <form id="profileForm" style="margin-top:16px; max-width:600px;">
    <div class="card">
      <h3 style="margin-top:0;">Business Information</h3>
      <label>Business Name *</label>
      <input name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required />
      <label>Email *</label>
      <input name="email" type="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required />
      <label>Phone</label>
      <input name="phone" type="tel" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" />
      <label>Business Address</label>
      <textarea name="address" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
      <input type="hidden" name="csrf" id="csrfField" />
      <button type="submit" class="btn" style="margin-top:12px;"><i class="fa-solid fa-save"></i> Save Changes</button>
    </div>
  </form>
</div>
<script>
document.getElementById('csrfField').value = document.querySelector('meta[name="csrf-token"]')?.content || '';
document.getElementById('profileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  alert('Profile update - API endpoint needed');
});
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

