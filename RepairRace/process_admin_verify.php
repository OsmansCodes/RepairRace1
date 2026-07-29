<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['admin']);

$db = new Database();
$technicianId = intval($_POST['technician_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($action === 'approve') {
    $db->update('technician_profiles', ['is_verified' => 1], "technician_id = $technicianId");
    flash('success', 'Technician approved.');
} elseif ($action === 'reject') {
    $db->update('technician_profiles', ['is_verified' => 0], "technician_id = $technicianId");
    $db->update('users', ['status' => 'suspended'], "user_id = $technicianId");
    flash('info', 'Technician application rejected and account suspended.');
}

header('Location: admin-dashboard.php');
exit;
