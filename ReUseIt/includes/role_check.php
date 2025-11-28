<?php
// includes/role_check.php - Role-based access control

function require_role($allowedRoles) {
    if (empty($_SESSION['user'])) {
        $base = compute_base_url();
        header("Location: {$base}/index.php");
        exit;
    }
    
    $userRole = $_SESSION['user']['role'] ?? '';
    if (!in_array($userRole, (array)$allowedRoles)) {
        $base = compute_base_url();
        $rolePath = get_role_path($userRole);
        header("Location: {$base}/pages/{$rolePath}/dashboard.php");
        exit;
    }
}

function get_role_path($role) {
    $roleMap = [
        'vendor' => 'vendors',
        'junkshop' => 'junkshops',
        'business' => 'business',
        'lgu' => 'lgu',
        'admin' => 'admin',
        'homeowner' => 'homeowners'
    ];
    return $roleMap[$role] ?? 'homeowners';
}

function can_access_page($page, $userRole) {
    $rolePermissions = [
        'homeowner' => ['dashboard', 'marketplace', 'waste_listing', 'transactions', 'chat', 'profile_settings', 'junkshop_finder'],
        'business' => ['dashboard', 'marketplace', 'waste_listing', 'transactions', 'chat', 'profile_settings', 'junkshop_finder', 'pickup_schedule', 'reports'],
        'vendor' => ['dashboard', 'marketplace', 'transactions', 'chat', 'profile_settings', 'collection', 'inventory', 'junkshop_finder'],
        'junkshop' => ['dashboard', 'marketplace', 'transactions', 'chat', 'profile_settings', 'inventory', 'pricing', 'requests', 'reports'],
        'lgu' => ['dashboard', 'map', 'reports', 'user_management', 'audit_compliance', 'facility_monitoring', 'transaction_monitoring'],
        'admin' => ['dashboard', 'user_management', 'content_management', 'report_management', 'system_analytics']
    ];
    
    return isset($rolePermissions[$userRole]) && in_array($page, $rolePermissions[$userRole]);
}

