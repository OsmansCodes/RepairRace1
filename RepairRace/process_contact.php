<?php
require_once __DIR__ . '/includes/Database.php';
require_once __DIR__ . '/includes/helpers.php';

$db = new Database();

$first = trim($_POST['first_name'] ?? '');
$last = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

// Ensure table exists
$createSql = "CREATE TABLE IF NOT EXISTS contact_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    email VARCHAR(150),
    phone VARCHAR(50),
    subject VARCHAR(150),
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";
$db->query($createSql);

$data = [
    'first_name' => $first,
    'last_name' => $last,
    'email' => $email,
    'phone' => $phone,
    'subject' => $subject,
    'message' => $message
];

$db->insert('contact_messages', $data);

flash('success', 'Thanks — we received your message and will get back to you soon.');
header('Location: contact.php');
exit;
