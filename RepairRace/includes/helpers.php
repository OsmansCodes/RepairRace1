<?php
// Small shared helpers used across pages/handlers.

function flash($type, $message) {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function money($amount) {
    return '৳' . number_format((float)$amount, 0);
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES);
}

function time_ago($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return floor($diff / 86400) . 'd ago';
}

function status_badge_class($status) {
    $map = [
        'open' => 'badge-info', 'assigned' => 'badge-warning', 'completed' => 'badge-success', 'cancelled' => 'badge-danger',
        'pending' => 'badge-warning', 'accepted' => 'badge-success', 'rejected' => 'badge-danger',
        'active' => 'badge-success', 'suspended' => 'badge-danger',
    ];
    return $map[$status] ?? 'badge-neutral';
}
