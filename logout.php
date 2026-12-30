<?php

require_once "config/config.php";
require_once "includes/auth.php";

// Destroy all session data

$_SESSION = [];

// Destroy session cookie if it exists

if (ini_get("session.use_cookies")) {

    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );

}

// Destroy session

session_destroy();

// Return to login

header("Location: " . BASE_URL . "login.php");

exit;

?>
