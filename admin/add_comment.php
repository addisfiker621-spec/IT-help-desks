<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";
require_once "../includes/notifications.php";

requireRole('admin');

$adminId = (int) getUserId();

$ticketId = (int) ($_POST['ticket_id'] ?? 0);

$comment = trim($_POST['comment'] ?? '');

$commentType = ($_POST['comment_type'] ?? 'public') === 'internal' ? 'internal' : 'public';

if ($ticketId <= 0 || $comment === '') {

    setFlashMessage(
        'danger',
        'Comment cannot be empty.'
    );

    redirect(
        BASE_URL . "admin/tickets.php"
    );

}

// =========================================================
// VERIFY TICKET EXISTS
// =========================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        employee_id

    FROM tickets

    WHERE id = ?

    LIMIT 1
");

$stmt->execute([$ticketId]);

$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {

    setFlashMessage(
        'danger',
        'Ticket not found.'
    );

    redirect(
        BASE_URL . "admin/tickets.php"
    );

}

// =========================================================
// INSERT COMMENT
// =========================================================

$stmt = $pdo->prepare("
    INSERT INTO ticket_comments
    (
        ticket_id,
        user_id,
        comment,
        type,
        created_at
    )

    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        NOW()
    )
");

$stmt->execute([
    $ticketId,
    $adminId,
    $comment,
    $commentType
]);

// =========================================================
// SEND NOTIFICATION TO EMPLOYEE
// =========================================================

if ($ticket['employee_id']) {
    createNotification(
        $pdo,
        $ticket['employee_id'],
        "Admin Comment",
        "Admin added a new comment to your ticket.",
        $ticketId,
        'ticket'
    );
}

setFlashMessage(
    'success',
    'Comment added successfully.'
);

redirect(
    BASE_URL . "admin/ticket_view.php?id=" . $ticketId
);

?>
