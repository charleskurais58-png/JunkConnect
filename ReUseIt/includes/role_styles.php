<?php
// includes/role_styles.php - Role-based UI styling
$role = $_SESSION['user']['role'] ?? 'homeowner';
$roleColors = [
    'homeowner' => ['primary' => '#2f7a3a', 'secondary' => '#4a9f5a', 'accent' => '#d4edda'],
    'business' => ['primary' => '#1e5a2a', 'secondary' => '#2f7a3a', 'accent' => '#cfe2ff'],
    'vendor' => ['primary' => '#d4a832', 'secondary' => '#f0c040', 'accent' => '#fff3cd'],
    'junkshop' => ['primary' => '#084298', 'secondary' => '#0d6efd', 'accent' => '#cfe2ff'],
    'lgu' => ['primary' => '#721c24', 'secondary' => '#dc3545', 'accent' => '#f8d7da'],
    'admin' => ['primary' => '#6c757d', 'secondary' => '#adb5bd', 'accent' => '#e9ecef']
];
$colors = $roleColors[$role] ?? $roleColors['homeowner'];
?>
<style>
:root {
    --role-primary: <?php echo $colors['primary']; ?>;
    --role-secondary: <?php echo $colors['secondary']; ?>;
    --role-accent: <?php echo $colors['accent']; ?>;
}
.role-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 0.85em;
    font-weight: 600;
    background: var(--role-accent);
    color: var(--role-primary);
    text-transform: capitalize;
}
.btn.role-primary {
    background: var(--role-primary);
    color: white;
}
.btn.role-primary:hover {
    background: var(--role-secondary);
}
.card.role-accent {
    border-left: 4px solid var(--role-primary);
    background: var(--role-accent);
}
</style>

