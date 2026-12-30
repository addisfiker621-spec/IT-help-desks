<?php
session_start();
require_once "config/config.php";

// Redirect based on user role
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? 'employee';
    
    switch ($role) {
        case 'admin':
            header("Location: admin/dashboard.php");
            break;
        case 'technician':
            header("Location: technician/dashboard.php");
            break;
        default:
            header("Location: employee/dashboard.php");
    }
    exit;
}

// Not logged in - redirect to login
header("Location: login.php");
exit;
?>