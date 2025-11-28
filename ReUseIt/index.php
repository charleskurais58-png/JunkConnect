<?php
// index.php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/security.php';
require_once __DIR__ . '/includes/url.php';
$base = compute_base_url();


// handle login & registration
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf'] ?? null)) {
        $message = 'Security check failed. Please refresh and try again.';
    } elseif (isset($_POST['login'])) {
        // login
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!throttle('login:' . $ip, 7, 300)) {
            $message = 'Too many attempts. Try again in a few minutes.';
        } else {
            $email = trim($_POST['email']);
            $pass = $_POST['password'];
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute(['email'=>$email]);
            $u = $stmt->fetch();
            if ($u && password_verify($pass, $u['password'])) {
                session_regenerate_id(true);
                // store minimal profile in session
                $_SESSION['user'] = ['id'=>$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];
                require_once __DIR__ . '/includes/role_check.php';
                $rolePath = get_role_path($u['role']);
                header("Location: {$base}/pages/{$rolePath}/dashboard.php");
                exit;
            } else {
                $message = 'Invalid credentials';
            }
        }
    } elseif (isset($_POST['register'])) {
        // register
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        if (!throttle('register:' . $ip, 5, 600)) {
            $message = 'Too many sign up attempts. Try again later.';
        } else {
            $name = trim($_POST['name']);
            $email = trim($_POST['email']);
            $role = $_POST['role'] ?? 'homeowner';
            $password = $_POST['password'] ?? '';
            if (!$name || !isValidEmail($email) || !isStrongPassword($password)) {
                $message = 'Invalid input. Use a valid email and a stronger password (8+ chars, include a number).';
            } else {
                // check existing
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email=:email");
                $stmt->execute(['email'=>$email]);
                if ($stmt->fetch()) {
                    $message = 'Email already registered';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (name,email,password,role,created_at) VALUES (:name,:email,:password,:role, NOW())");
                    $stmt->execute(['name'=>$name,'email'=>$email,'password'=>$hash,'role'=>$role]);
                    $id = $pdo->lastInsertId();
                    session_regenerate_id(true);
                    $_SESSION['user'] = ['id'=>$id,'name'=>$name,'email'=>$email,'role'=>$role];
                    require_once __DIR__ . '/includes/role_check.php';
                    $rolePath = get_role_path($role);
                    header("Location: {$base}/pages/{$rolePath}/dashboard.php");
                    exit;
                }
            }
        }
    }
}
include __DIR__ . '/includes/header.php';
?>

<div>
  <div style="text-align:center; margin-bottom:24px;">
    <h1 style="font-size:2.5em; margin:0; color:var(--green);"><i class="fa-solid fa-recycle"></i> JunkConnect </h1>
    <p style="font-size:1.1em; color:var(--muted); margin-top:8px;">Sustainable Waste Management & Marketplace Platform</p>
  </div>

  <?php if($message): ?>
    <div class="card" style="margin-bottom:16px; background:#fee; border-left:4px solid #9b1c1c; padding:12px;">
      <strong style="color:#9b1c1c;">⚠️ <?php echo htmlspecialchars($message); ?></strong>
    </div>
  <?php endif; ?>

  <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:24px;">
    <div class="card" style="background:linear-gradient(135deg, var(--green) 0%, #1e5a2a 100%); color:white;">
      <h3 style="margin-top:0;"><i class="fa-solid fa-leaf"></i> Why JunkConnect?</h3>
      <ul style="line-height:1.8;">
        <li>Connect homeowners with waste buyers</li>
        <li>AI-powered pricing suggestions</li>
        <li>Real-time marketplace tracking</li>
        <li>Support sustainable recycling</li>
      </ul>
    </div>
    <div class="card" style="background:linear-gradient(135deg, var(--yellow) 0%, #d4a832 100%);">
      <h3 style="margin-top:0;"><i class="fa-solid fa-users"></i> Who Can Join?</h3>
      <ul style="line-height:1.8;">
        <li><strong>Homeowners</strong> - Sell your recyclables</li>
        <li><strong>Vendors</strong> - Collect and trade waste</li>
        <li><strong>Junkshops</strong> - Manage inventory & pricing</li>
        <li><strong>Businesses</strong> - Bulk waste management</li>
        <li><strong>LGU</strong> - Monitor & regulate activities</li>
      </ul>
    </div>
  </div>

  <div style="display:flex; gap:14px; flex-wrap:wrap;">
    <div class="card" style="width:100%; max-width:400px;">
      <h3 style="margin-top:0;"><i class="fa-solid fa-right-to-bracket"></i> Sign In</h3>
      <form method="post">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>" />
        <label>Email</label>
        <input type="email" name="email" required placeholder="your@email.com" />
        <label>Password</label>
        <input type="password" name="password" required placeholder="Enter your password" />
        <div style="margin-top:12px; display:flex; gap:8px;">
          <button class="btn" name="login" type="submit" style="flex:1;"><i class="fa-solid fa-sign-in-alt"></i> Sign In</button>
          <a class="btn alt" href="<?php echo $base; ?>/pages/auth/register.php" style="flex:1; text-align:center;"><i class="fa-solid fa-user-plus"></i> Register</a>
        </div>
      </form>
    </div>

    <div class="card" style="flex:1; min-width:320px;">
      <h3 style="margin-top:0;"><i class="fa-solid fa-user-plus"></i> Create New Account</h3>
      <p class="small">Choose your role and start managing waste sustainably. All accounts are free to create.</p>
      <form method="post">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($csrf); ?>" />
        <label>Full Name</label>
        <input name="name" required placeholder="John Doe" />
        <label>Email Address</label>
        <input name="email" type="email" required placeholder="john@example.com" />
        <label>Password <span class="small">(8+ chars, include a number)</span></label>
        <input name="password" type="password" required placeholder="Secure password" />
        <label>I am a...</label>
        <select name="role" required>
          <option value="homeowner">🏠 Homeowner</option>
          <option value="vendor">🚚 Junk Vendor</option>
          <option value="junkshop">🏪 Junkshop Owner</option>
          <option value="business">🏢 Business Owner</option>
          <option value="lgu">🏛️ Local Government Unit (LGU)</option>
        </select>
        <div style="margin-top:12px;">
          <button class="btn" name="register" type="submit" style="width:100%;"><i class="fa-solid fa-rocket"></i> Register & Get Started</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card" style="margin-top:16px; background:#f8f9fa; border-left:4px solid var(--green);">
    <strong><i class="fa-solid fa-info-circle"></i> Getting Started:</strong>
    <ol style="line-height:2; margin:8px 0 0 0; padding-left:20px;">
      <li>Register an account with your preferred role</li>
      <li>Complete your profile settings</li>
      <li>Start listing waste items or browse the marketplace</li>
      <li>Use AI assistant for pricing and categorization</li>
    </ol>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
