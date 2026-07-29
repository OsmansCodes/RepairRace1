<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['technician']);

$db = new Database();
$requestId = intval($_POST['request_id'] ?? 0);
$request = $db->fetchOne("SELECT * FROM repair_requests WHERE request_id = $requestId LIMIT 1");

if (!$request || (int)$request['assigned_technician_id'] !== (int)$_SESSION['user_id'] || $request['status'] !== 'assigned') {
    flash('danger', 'This job cannot be marked complete.');
    header('Location: technician-dashboard.php');
    exit;
}

$db->update('repair_requests', [
    'status' => 'completed',
    'completed_at' => date('Y-m-d H:i:s'),
], "request_id = $requestId");

$db->query("UPDATE technician_profiles SET completed_jobs = completed_jobs + 1 WHERE technician_id = " . (int)$_SESSION['user_id']);

flash('success', 'Job marked as complete.');
header('Location: request-detail.php?id=' . $requestId);
exit;
