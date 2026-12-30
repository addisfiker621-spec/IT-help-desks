<?php

/**
 * Start the PHP session.
 *
 * A session allows us to remember that a user
 * has successfully logged in.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check whether the user is logged in.
 *
 * @return bool
 */

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

/**
 * Require the user to be logged in.
 *
 * If the user is not logged in,
 * send them to the login page.
 */

function requireLogin()
{
    if (!isLoggedIn()) {

        header("Location: " . BASE_URL . "login.php");
        exit;

    }
}

/**
 * Get the currently logged-in user's ID.
 *
 * @return int|null
 */

function getUserId()
{
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get the currently logged-in user's role.
 *
 * @return string|null
 */

function getUserRole()
{
    return $_SESSION['user_role'] ?? null;
}

/**
 * Check whether the logged-in user has
 * a specific role.
 *
 * Example:
 *
 * hasRole('admin')
 */

function hasRole($role)
{
    return getUserRole() === $role;
}

/**
 * Require a specific role.
 *
 * Example:
 *
 * requireRole('admin');
 */

function requirePasswordChange()
{
    if (!isLoggedIn()) {
        return;
    }

    $currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');

    if ((int) ($_SESSION['must_change_password'] ?? 0) === 1
        && $currentPage !== 'change_password.php') {
        redirect(BASE_URL . "change_password.php");
    }
}

function requireRole($role)
{
    requireLogin();
    requirePasswordChange();

    if (!hasRole($role)) {

        http_response_code(403);

        die("Access Denied");

    }
}

?>

