<?php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/url.php';
$base = compute_base_url();

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf'] ?? null)) {
        $message = 'Security check failed. Please refresh and try again.';
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!throttle('register:' . $ip, 5, 600)) {
            $message = 'Too many sign up attempts. Try again later.';
        } else {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = $_POST['role'] ?? 'homeowner';
            $password = $_POST['password'] ?? '';
            if (!$name || !isValidEmail($email) || !isStrongPassword($password)) $message = 'Invalid input. Use a valid email and a stronger password (8+ chars, include a number).';
            else {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email=:email");
                $stmt->execute(['email'=>$email]);
                if ($stmt->fetch()) $message = 'Email exists';
                else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role,created_at) VALUES (:name,:email,:password,:role,NOW())");
                    $stmt->execute(['name'=>$name,'email'=>$email,'password'=>$hash,'role'=>$role]);
                    session_regenerate_id(true);
                    $_SESSION['user'] = ['id'=>$pdo->lastInsertId(),'name'=>$name,'email'=>$email,'role'=>$role];
                    header("Location: {$base}/pages/{$role}/dashboard.php");
                    exit;
                }
            }
        }
    }
}
$csrf = ensureCsrfToken();
include __DIR__ . '/../../includes/header.php';
?>
<div>
  <h3>Register</h3>
  <?php if($message): ?><div class="card small" style="color:#9b1c1c;"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>" />
    <label>Name</label><input name="name" />
    <label>Email</label><input name="email" type="email" />
    <label>Password</label><input name="password" type="password" />
    <label>Role</label>
    <select name="role">
      <option>homeowner</option><option>vendor</option><option>junkshop</option><option>business</option><option>lgu</option>
    </select>
    <div style="margin-top:8px;"><button class="btn" type="submit">Register</button></div>
  </form>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
