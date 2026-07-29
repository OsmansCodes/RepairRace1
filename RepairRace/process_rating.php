<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['customer']);

$db = new Database();
$requestId = intval($_POST['request_id'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');

$request = $db->fetchOne("SELECT * FROM repair_requests WHERE request_id = $requestId LIMIT 1");

if (!$request || (int)$request['customer_id'] !== (int)$_SESSION['user_id'] || $request['status'] !== 'completed') {
    flash('danger', 'This request cannot be rated right now.');
    header('Location: my-requests.php');
    exit;
}

$existing = $db->fetchOne("SELECT review_id FROM reviews WHERE request_id = $requestId LIMIT 1");
if ($existing) {
    header('Location: request-detail.php?id=' . $requestId);
    exit;
}

if ($rating < 1 || $rating > 5) {
    flash('danger', 'Please choose a rating between 1 and 5 stars.');
    header('Location: request-detail.php?id=' . $requestId);
    exit;
}

$techId = (int)$request['assigned_technician_id'];

$db->insert('reviews', [
    'request_id' => $requestId,
    'customer_id' => $_SESSION['user_id'],
    'technician_id' => $techId,
    'rating' => $rating,
    'comment' => $comment,
]);

$profile = $db->fetchOne("SELECT * FROM technician_profiles WHERE technician_id = $techId LIMIT 1");
if ($profile) {
    $newCount = (int)$profile['total_reviews'] + 1;
    $newRating = round((((float)$profile['rating'] * (int)$profile['total_reviews']) + $rating) / $newCount, 2);
    $db->update('technician_profiles', ['rating' => $newRating, 'total_reviews' => $newCount], "technician_id = $techId");
}

flash('success', 'Thanks for your feedback!');
header('Location: request-detail.php?id=' . $requestId);
exit;
