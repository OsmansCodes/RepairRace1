<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';
require_login(['customer']);

$db = new Database();

$device_type = trim($_POST['device_type'] ?? '');
$issue_description = trim($_POST['issue_description'] ?? '');
$address = trim($_POST['address'] ?? '');
$latitude = $_POST['latitude'] ?? null;
$longitude = $_POST['longitude'] ?? null;
$urgency = in_array($_POST['urgency'] ?? '', ['Low', 'Medium', 'High'], true) ? $_POST['urgency'] : 'Medium';

if (!$device_type || !$issue_description || !is_numeric($latitude) || !is_numeric($longitude)) {
    flash('danger', 'Please describe the problem and set a location on the map.');
    header('Location: post-repair.php');
    exit;
}

$db->insert('repair_requests', [
    'customer_id' => $_SESSION['user_id'],
    'device_type' => $device_type,
    'issue_description' => $issue_description,
    'address' => $address,
    'latitude' => $latitude,
    'longitude' => $longitude,
    'urgency' => $urgency,
    'status' => 'open',
]);
$requestId = $db->getLastId();

$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

function save_media($db, $requestId, $uploadDir, $file, $type, $allowedExt) {
    if ($file['error'] !== UPLOAD_ERR_OK) return;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) return;
    $safeName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target = $uploadDir . '/' . $safeName;
    if (move_uploaded_file($file['tmp_name'], $target)) {
        $db->insert('request_media', [
            'request_id' => $requestId,
            'media_type' => $type,
            'file_path' => 'uploads/' . $safeName,
        ]);
    }
}

$imageExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$videoExt = ['mp4', 'mov', 'webm', 'avi'];

if (!empty($_FILES['photos']) && is_array($_FILES['photos']['name'])) {
    $count = count($_FILES['photos']['name']);
    for ($i = 0; $i < $count; $i++) {
        if ($_FILES['photos']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $file = [
            'name' => $_FILES['photos']['name'][$i],
            'tmp_name' => $_FILES['photos']['tmp_name'][$i],
            'error' => $_FILES['photos']['error'][$i],
        ];
        save_media($db, $requestId, $uploadDir, $file, 'photo', $imageExt);
    }
}

if (!empty($_FILES['video']) && $_FILES['video']['error'] !== UPLOAD_ERR_NO_FILE) {
    save_media($db, $requestId, $uploadDir, $_FILES['video'], 'video', $videoExt);
}

flash('success', 'Your repair request is live — verified technicians can now bid on it.');
header('Location: request-detail.php?id=' . $requestId);
exit;
