<?php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/url.php';
$base = compute_base_url();
$csrf = ensureCsrfToken();
include __DIR__ . '/../../includes/header.php';
?>

<div>
  <h2>Sign in</h2>
  <div class="small">Use your email and password to sign in.</div>
  <form method="post" action="../../index.php" style="margin-top:10px; max-width:420px;">
    <input type="hidden" name="login" value="1" />
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>" />
    <label>Email</label><input name="email" type="email" required />
    <label>Password</label><input name="password" type="password" required />
    <div style="margin-top:8px;">
      <button class="btn" type="submit">Sign in</button>
      <a class="btn alt" href="<?php echo $base; ?>/index.php?action=register" style="margin-left:8px;">Create account</a>
    </div>
  </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>

