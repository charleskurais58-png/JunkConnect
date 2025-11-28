<?php
require_once __DIR__ . '/../../includes/db_connect.php';
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2>Inventory</h2>
  <div class="small">Manage current stock and pricing.</div>
  <table style="margin-top:10px;">
    <thead><tr><th>Material</th><th>Qty</th><th>Unit</th><th>Price</th></tr></thead>
    <tbody><tr><td>—</td><td>—</td><td>—</td><td>—</td></tr></tbody>
  </table>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

