<?php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/role_check.php';
require_role(['junkshop']);
include __DIR__ . '/../../includes/header.php';
?>
<div>
  <h2><i class="fa-solid fa-comments"></i> Chat / Messages</h2>
  <div class="small">Communicate with sellers and buyers</div>
  <div class="card" style="margin-top:16px;">
    <div class="small">Messaging system - Negotiate trades with homeowners, businesses, and vendors</div>
  </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>

