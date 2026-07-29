<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['admin']);

$db = new Database();
$userId = intval($_POST['user_id'] ?? 0);
$action = $_POST['action'] ?? '';

if ($action === 'suspend') {
    $db->update('users', ['status' => 'suspended'], "user_id = $userId");
    flash('info', 'User suspended.');
} elseif ($action === 'activate') {
    $db->update('users', ['status' => 'active'], "user_id = $userId");
    flash('success', 'User activated.');
}

header('Location: admin-dashboard.php');
exit;
