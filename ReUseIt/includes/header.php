<?php
// includes/header.php
require_once __DIR__ . '/url.php';
require_once __DIR__ . '/security.php';
$base = compute_base_url();
$__csrf = ensureCsrfToken();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>ReUseIt</title>
<meta name="csrf-token" content="<?php echo htmlspecialchars($__csrf); ?>" />

<!-- Leaflet CSS - Local with CDN fallback -->
<link rel="stylesheet" href="<?php echo $base; ?>/assets/libs/leaflet/leaflet.css" onerror="this.onerror=null;this.href='https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'"/>
<!-- Leaflet JS - Local with CDN fallback -->
<script src="<?php echo $base; ?>/assets/libs/leaflet/leaflet.js" onerror="this.onerror=null;this.src='https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'"></script>

<!-- Chart.js - Local with CDN fallback -->
<script src="<?php echo $base; ?>/assets/libs/chartjs/chart.umd.min.js" onerror="this.onerror=null;this.src='https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js'"></script>

<!-- Font Awesome - Local with CDN fallback -->
<link href="<?php echo $base; ?>/assets/libs/fontawesome/css/all.min.css" rel="stylesheet" onerror="this.onerror=null;this.href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css'"/>

<link rel="stylesheet" href="<?php echo $base; ?>/assets/css/style.css" />
<?php if (!empty($_SESSION['user'])): ?>
  <?php include __DIR__ . '/role_styles.php'; ?>
<?php endif; ?>
<script defer src="<?php echo $base; ?>/assets/js/script.js"></script>
</head>
<body>
<header>
  <div class="brand"><i class="fa-solid fa-recycle"></i>JunkConnect</div>
  <div class="actions">
    <div id="signedAs" class="small">
        <?php if(!empty($_SESSION['user'])): ?>
            <?php echo htmlspecialchars($_SESSION['user']['name']); ?> (<?php echo htmlspecialchars($_SESSION['user']['role']); ?>)
        <?php else: ?>
            Not signed in
        <?php endif; ?>
    </div>
    <?php if(!empty($_SESSION['user'])): ?>
      <div style="position:relative;">
        <button id="notificationBell" class="btn alt" title="Notifications" style="position:relative;">
          <i class="fa-solid fa-bell"></i>
          <span id="notificationBadge" style="display:none; position:absolute; top:-4px; right:-4px; background:red; color:white; border-radius:50%; width:18px; height:18px; font-size:10px; line-height:18px; text-align:center;">0</span>
        </button>
        <div id="notificationDropdown" style="display:none; position:absolute; top:100%; right:0; background:white; border:1px solid #ddd; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.1); min-width:300px; max-width:400px; max-height:400px; overflow-y:auto; z-index:1000; margin-top:8px;">
          <div style="padding:12px; border-bottom:1px solid #ddd; display:flex; justify-content:space-between; align-items:center;">
            <strong>Notifications</strong>
            <button id="markAllReadBtn" class="btn alt small">Mark All Read</button>
          </div>
          <div id="notificationList" style="max-height:350px; overflow-y:auto;">
            <div class="small" style="padding:12px; text-align:center;">Loading...</div>
          </div>
        </div>
      </div>
    <?php endif; ?>
    <button id="themeToggle" class="btn alt" title="Toggle theme"><i class="fa-solid fa-moon"></i></button>
    <?php if(empty($_SESSION['user'])): ?>
      <a class="btn alt" href="<?php echo $base; ?>/index.php?action=login"><i class="fa-solid fa-right-to-bracket"></i> Sign in</a>
    <?php else: ?>
      <a class="btn" href="<?php echo $base; ?>/pages/auth/logout.php">Logout</a>
    <?php endif; ?>
  </div>
</header>

<div class="wrap">
  <nav class="side card" id="sidebar">
    

    <div style="margin-top:10px" id="navButtons">
      <?php
      $role = $_SESSION['user']['role'] ?? 'homeowner';
      $rolePath = $role === 'vendor' ? 'vendors' : ($role === 'junkshop' ? 'junkshops' : ($role === 'business' ? 'business' : ($role === 'lgu' ? 'lgu' : ($role === 'admin' ? 'admin' : 'homeowners'))));
      ?>
      <a href="<?php echo $base; ?>/pages/<?php echo $rolePath; ?>/dashboard.php" class="navbtn"><i class="fa-solid fa-tachometer-alt"></i> Dashboard</a>
      <a href="<?php echo $base; ?>/pages/<?php echo $rolePath; ?>/marketplace.php" class="navbtn"><i class="fa-solid fa-store"></i> Marketplace</a>
      <?php if ($role === 'homeowner' || $role === 'business'): ?>
        <a href="<?php echo $base; ?>/pages/<?php echo $rolePath; ?>/waste_listing.php" class="navbtn"><i class="fa-solid fa-list"></i> Waste Listing</a>
        <a href="<?php echo $base; ?>/pages/<?php echo $rolePath; ?>/junkshop_finder.php" class="navbtn"><i class="fa-solid fa-search"></i> Find Junkshops</a>
      <a href="<?php echo $base; ?>/pages/homeowners/gps_tracker.php" class="navbtn"><i class="fa-solid fa-crosshairs"></i> GPS Tracker</a>
      <?php endif; ?>
      <?php if ($role === 'vendor'): ?>
        <a href="<?php echo $base; ?>/pages/vendors/collection.php" class="navbtn"><i class="fa-solid fa-route"></i> Routes & Pickups</a>
        <a href="<?php echo $base; ?>/pages/vendors/inventory.php" class="navbtn"><i class="fa-solid fa-boxes"></i> Inventory</a>
      <?php endif; ?>
      <?php if ($role === 'junkshop'): ?>
        <a href="<?php echo $base; ?>/pages/junkshops/inventory.php" class="navbtn"><i class="fa-solid fa-boxes"></i> Inventory</a>
        <a href="<?php echo $base; ?>/pages/junkshops/pricing.php" class="navbtn"><i class="fa-solid fa-tags"></i> Pricing</a>
        <a href="<?php echo $base; ?>/pages/junkshops/requests.php" class="navbtn"><i class="fa-solid fa-inbox"></i> Trade Requests</a>
      <?php endif; ?>
      <a href="<?php echo $base; ?>/pages/<?php echo $rolePath; ?>/transactions.php" class="navbtn"><i class="fa-solid fa-exchange-alt"></i> Transactions</a>
      <a href="<?php echo $base; ?>/pages/<?php echo $rolePath; ?>/chat.php" class="navbtn"><i class="fa-solid fa-comments"></i> Chat / Messages</a>
      <a href="<?php echo $base; ?>/pages/<?php echo $rolePath; ?>/profile_settings.php" class="navbtn"><i class="fa-solid fa-user"></i> Profile Settings</a>
      <?php if ($role === 'lgu'): ?>
        <a href="<?php echo $base; ?>/pages/lgu/map.php" class="navbtn"><i class="fa-solid fa-map"></i> Map / Tracking</a>
        <a href="<?php echo $base; ?>/pages/lgu/reports.php" class="navbtn"><i class="fa-solid fa-chart-bar"></i> Reports</a>
      <?php endif; ?>
      <?php if ($role === 'admin'): ?>
        <a href="<?php echo $base; ?>/pages/admin/dashboard.php" class="navbtn"><i class="fa-solid fa-shield"></i> Admin Console</a>
      <?php endif; ?>
    </div>
  </nav>

  <main class="view card" id="mainView">
