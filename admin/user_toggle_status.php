<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('admin');

$userId = (int) ($_GET['id'] ?? 0);

if ($userId <= 0) {

    setFlashMessage(
        'danger',
        'Invalid user.'
    );

    redirect(
        BASE_URL . "admin/users.php"
    );

}

// =========================================================
// Prevent Self-Deactivation
// =========================================================

if ($userId === (int) getUserId()) {

    setFlashMessage(
        'danger',
        'You cannot deactivate your own account.'
    );

    redirect(
        BASE_URL . "admin/users.php"
    );

}

// =========================================================
// Get User
// =========================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        name,
        status

    FROM users

    WHERE id = ?

    LIMIT 1
");

$stmt->execute([$userId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {

    setFlashMessage(
        'danger',
        'User not found.'
    );

    redirect(
        BASE_URL . "admin/users.php"
    );

}

// =========================================================
// Toggle Status
// =========================================================

$newStatus =
    $user['status'] === 'active'
        ? 'inactive'
        : 'active';

$stmt = $pdo->prepare("
    UPDATE users

    SET status = ?

    WHERE id = ?
");

$stmt->execute([
    $newStatus,
    $userId
]);

// =========================================================
// Activity Log
// =========================================================

$stmt = $pdo->prepare("
    INSERT INTO activity_logs
    (
        user_id,
        action,
        description
    )
    VALUES
    (
        ?,
        ?,
        ?
    )
");

$stmt->execute([
    getUserId(),
    'User Status Changed',
    "Changed {$user['name']} status to {$newStatus}"
]);

setFlashMessage(
    'success',
    "User {$newStatus} successfully."
);

redirect(
    BASE_URL . "admin/users.php"
);
