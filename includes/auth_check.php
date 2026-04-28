<?php
// includes/auth_check.php
// Usage: require_once '../includes/auth_check.php'; auth_require('admin'); or auth_require('user');
function auth_require($role = null) {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php'); exit;
    }
    if ($role && $_SESSION['role'] !== $role) {
        // Wrong role — redirect to their correct area
        if ($_SESSION['role'] === 'admin') {
            header('Location: ../admin/dashboard.php');
        } else {
            header('Location: ../user/predict.php');
        }
        exit;
    }
}
