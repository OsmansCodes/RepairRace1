<?php
// Session + role helpers shared by every page that needs to know who is logged in.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function current_role() {
    return $_SESSION['user_type'] ?? null;
}

function dashboard_url_for($user_type) {
    switch ($user_type) {
        case 'technician': return 'technician-dashboard.php';
        case 'admin': return 'admin-dashboard.php';
        default: return 'my-requests.php';
    }
}

// Call at the top of a page that requires login. Pass an array of allowed
// roles (e.g. ['customer']) to also enforce role, or leave null for "any logged-in user".
function require_login($allowedRoles = null) {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
    if ($allowedRoles !== null && !in_array(current_role(), $allowedRoles, true)) {
        header('Location: ' . dashboard_url_for(current_role()));
        exit;
    }
}

function current_user($db) {
    if (!is_logged_in()) return null;
    return $db->fetchOne("SELECT * FROM users WHERE user_id = " . intval($_SESSION['user_id']) . " LIMIT 1");
}
