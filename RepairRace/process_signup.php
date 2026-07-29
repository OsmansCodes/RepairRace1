<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$db = new Database();

$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$password = $_POST['password'] ?? '';
$user_type = in_array($_POST['userType'] ?? '', ['customer', 'technician'], true) ? $_POST['userType'] : 'customer';

if (!$first_name || !$last_name || !$email || strlen($password) < 6) {
    flash('danger', 'Please fill in your name, email, and a password of at least 6 characters.');
    header('Location: login.php?tab=signup');
    exit;
}

$existing = $db->fetchOne("SELECT user_id FROM users WHERE email = '" . $db->escape($email) . "' LIMIT 1");
if ($existing) {
    flash('danger', 'An account with that email already exists — try logging in instead.');
    header('Location: login.php');
    exit;
}

$db->insert('users', [
    'first_name' => $first_name,
    'last_name' => $last_name,
    'email' => $email,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'phone' => $phone,
    'user_type' => $user_type,
    'status' => 'active',
]);
$userId = $db->getLastId();

if ($user_type === 'technician') {
    $specialization = trim($_POST['specialization'] ?? '') ?: 'General Repair';
    $experience = intval($_POST['experience_years'] ?? 0);
    $bio = trim($_POST['bio'] ?? '');

    $db->insert('technician_profiles', [
        'technician_id' => $userId,
        'specialization' => $specialization,
        'experience_years' => $experience,
        'bio' => $bio,
        'is_verified' => 0,
    ]);
}

$_SESSION['user_id'] = $userId;
$_SESSION['user_type'] = $user_type;

if ($user_type === 'technician') {
    flash('info', 'Welcome! Your account is pending admin verification — you can browse jobs now, and bid once verified.');
} else {
    flash('success', 'Welcome to RepairRace! Post your first repair request below.');
}

header('Location: ' . dashboard_url_for($user_type));
exit;
