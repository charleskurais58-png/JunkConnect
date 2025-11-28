<?php
require_once __DIR__ . '/../../includes/db_connect.php';
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2>Business Profile</h2>
  <div class="small">Manage your company details and preferences.</div>
  <form style="margin-top:10px; max-width:520px;">
    <label>Business name</label><input />
    <label>Contact email</label><input type="email" />
    <label>Address</label><input />
    <div style="margin-top:8px;"><button class="btn" type="button" onclick="notify('Saved (demo)')">Save</button></div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

