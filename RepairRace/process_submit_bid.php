<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['technician']);

$db = new Database();
$requestId = intval($_POST['request_id'] ?? 0);
$techId = (int)$_SESSION['user_id'];

$profile = $db->fetchOne("SELECT * FROM technician_profiles WHERE technician_id = $techId LIMIT 1");
if (!$profile || !$profile['is_verified']) {
    flash('danger', 'Your account needs to be verified before you can bid.');
    header('Location: request-detail.php?id=' . $requestId);
    exit;
}

$request = $db->fetchOne("SELECT * FROM repair_requests WHERE request_id = $requestId LIMIT 1");
if (!$request || $request['status'] !== 'open') {
    flash('danger', 'This job is no longer open for bidding.');
    header('Location: technician-dashboard.php');
    exit;
}

$existing = $db->fetchOne("SELECT bid_id FROM bids WHERE request_id = $requestId AND technician_id = $techId LIMIT 1");
if ($existing) {
    flash('info', "You've already bid on this job.");
    header('Location: request-detail.php?id=' . $requestId);
    exit;
}

$serviceCost = floatval($_POST['service_cost'] ?? 0);
$includesTransport = !empty($_POST['includes_transport']) ? 1 : 0;
$transportCost = $includesTransport ? floatval($_POST['transport_cost'] ?? 0) : 0;
$estimatedTime = trim($_POST['estimated_time'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($serviceCost <= 0 || !$estimatedTime) {
    flash('danger', 'Please enter a valid service cost and estimated time.');
    header('Location: request-detail.php?id=' . $requestId);
    exit;
}

$db->insert('bids', [
    'request_id' => $requestId,
    'technician_id' => $techId,
    'service_cost' => $serviceCost,
    'includes_transport' => $includesTransport,
    'transport_cost' => $transportCost,
    'estimated_time' => $estimatedTime,
    'message' => $message,
    'status' => 'pending',
]);

flash('success', 'Your bid has been submitted.');
header('Location: request-detail.php?id=' . $requestId);
exit;
