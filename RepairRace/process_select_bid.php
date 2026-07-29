<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['customer']);

$db = new Database();
$requestId = intval($_POST['request_id'] ?? 0);
$bidId = intval($_POST['bid_id'] ?? 0);

$request = $db->fetchOne("SELECT * FROM repair_requests WHERE request_id = $requestId LIMIT 1");
$bid = $db->fetchOne("SELECT * FROM bids WHERE bid_id = $bidId AND request_id = $requestId LIMIT 1");

if (!$request || !$bid || (int)$request['customer_id'] !== (int)$_SESSION['user_id'] || $request['status'] !== 'open') {
    flash('danger', 'That bid could not be selected.');
    header('Location: request-detail.php?id=' . $requestId);
    exit;
}

$db->update('repair_requests', [
    'status' => 'assigned',
    'assigned_technician_id' => $bid['technician_id'],
    'assigned_bid_id' => $bidId,
], "request_id = $requestId");

$db->update('bids', ['status' => 'accepted'], "bid_id = $bidId");
$db->update('bids', ['status' => 'rejected'], "request_id = $requestId AND bid_id != $bidId");

flash('success', 'Technician selected — they have been notified.');
header('Location: request-detail.php?id=' . $requestId);
exit;
