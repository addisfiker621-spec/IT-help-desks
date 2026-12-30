<?php

require_once __DIR__ . "/../config/config.php";
require_once __DIR__ . "/functions.php";

?>

<!DOCTYPE html>

<html lang="en" dir="ltr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title><?= e(APP_NAME) ?></title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>assets/css/style.css"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
    >

    <!-- FullCalendar -->
    <link
        href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.css"
        rel="stylesheet"
    >

    <script
        src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"
    ></script>

</head>

<body>

    <!-- Floating Back Button -->
    <button id="backBtn" class="back-btn" title="Go Back" onclick="goBackSafely();">
        <i class="fas fa-arrow-left"></i>
    </button>

    <script>
        function goBackSafely() {
            // Store when we click back
            const backClickTime = Date.now();
            sessionStorage.setItem('lastBackClick', backClickTime);
            
            // Go back in history
            window.history.back();
            
            // After 800ms, if we're on an error/access denied page, redirect to dashboard
            setTimeout(() => {
                if (document.body.innerText.includes('Access Denied') || 
                    document.body.innerText.includes('error') ||
                    document.title.includes('error')) {
                    // Redirect to appropriate dashboard based on role
                    const userRole = getUserRole();
                    const baseUrl = '<?= BASE_URL ?>';
                    
                    if (userRole === 'admin') {
                        window.location.href = baseUrl + 'admin/dashboard.php';
                    } else if (userRole === 'technician') {
                        window.location.href = baseUrl + 'technician/dashboard.php';
                    } else {
                        window.location.href = baseUrl + 'employee/dashboard.php';
                    }
                }
            }, 800);
        }
        
        function getUserRole() {
            // Try to get role from page data attribute or localStorage
            const role = document.body.getAttribute('data-user-role');
            if (role) return role;
            
            // Default to checking which page we're on
            const url = window.location.href;
            if (url.includes('/admin/')) return 'admin';
            if (url.includes('/technician/')) return 'technician';
            if (url.includes('/employee/')) return 'employee';
            
            return 'employee'; // default
        }
    </script>

