<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['admin']);

$db = new Database();
$requestId = intval($_POST['request_id'] ?? 0);

$db->update('repair_requests', ['status' => 'cancelled'], "request_id = $requestId");

flash('info', 'Request removed.');
header('Location: admin-dashboard.php');
exit;
