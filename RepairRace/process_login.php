<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$db = new Database();

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    flash('danger', 'Please enter your email and password.');
    header('Location: login.php');
    exit;
}

$user = $db->fetchOne("SELECT * FROM users WHERE email = '" . $db->escape($email) . "' LIMIT 1");

if (!$user || !password_verify($password, $user['password_hash'])) {
    flash('danger', 'Incorrect email or password.');
    header('Location: login.php');
    exit;
}

if ($user['status'] === 'suspended') {
    flash('danger', 'This account has been suspended. Contact support for help.');
    header('Location: login.php');
    exit;
}

$_SESSION['user_id'] = (int)$user['user_id'];
$_SESSION['user_type'] = $user['user_type'];

header('Location: ' . dashboard_url_for($user['user_type']));
exit;
