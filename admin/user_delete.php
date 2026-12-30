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

if ($userId === (int) getUserId()) {

    setFlashMessage(
        'danger',
        'You cannot delete your own account.'
    );

    redirect(
        BASE_URL . "admin/users.php"
    );

}

$stmt = $pdo->prepare("
    SELECT
        id,
        name,
        email,
        role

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

$stmt = $pdo->prepare("
    DELETE FROM tickets
    WHERE employee_id = ?
       OR technician_id = ?
");

$stmt->execute([
    $userId,
    $userId
]);

$stmt = $pdo->prepare("
    DELETE FROM users
    WHERE id = ?
");

$stmt->execute([$userId]);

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
    'User Deleted',
    "Deleted user {$user['name']} ({$user['email']})"
]);

setFlashMessage(
    'success',
    "User {$user['name']} deleted successfully."
);

redirect(
    BASE_URL . "admin/users.php"
);
