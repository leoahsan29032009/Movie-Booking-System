<?php
require_once '../includes/auth.php';

$auth->logout();

// Check if user was in admin panel
$referer = $_SERVER['HTTP_REFERER'] ?? '';
if (strpos($referer, '/admin/') !== false) {
    // If coming from admin panel, redirect to admin login
    header('Location: ../public/admin/index.php');
} else {
    // If coming from public area, redirect to public homepage
    header('Location: index.php?message=logged_out');
}
exit;
?>
