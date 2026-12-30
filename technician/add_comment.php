<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";
require_once "../includes/notifications.php";

requireRole('technician');

$technicianId = (int) getUserId();

$ticketId =
    (int) ($_POST['ticket_id'] ?? 0);

$comment =
    trim($_POST['comment'] ?? '');

$commentType = ($_POST['comment_type'] ?? 'public') === 'internal' ? 'internal' : 'public';

if (
    $ticketId <= 0 ||
    $comment === ''
) {

    setFlashMessage(
        'danger',
        'Comment cannot be empty.'
    );

    redirect(
        BASE_URL .
        "technician/tickets.php"
    );

}

// =========================================================
// VERIFY TICKET OWNERSHIP
// =========================================================

$stmt = $pdo->prepare("
    SELECT
        id

    FROM tickets

    WHERE id = ?

    AND technician_id = ?

    LIMIT 1
");

$stmt->execute([
    $ticketId,
    $technicianId
]);

if (!$stmt->fetch()) {

    setFlashMessage(
        'danger',
        'You cannot comment on this ticket.'
    );

    redirect(
        BASE_URL .
        "technician/tickets.php"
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
    $technicianId,
    $comment,
    $commentType

]);

// =========================================================
// GET EMPLOYEE ID AND SEND NOTIFICATION
// =========================================================

$stmt = $pdo->prepare("SELECT employee_id FROM tickets WHERE id = ?");
$stmt->execute([$ticketId]);
$employeeId = $stmt->fetchColumn();

if ($employeeId) {
    createNotification(
        $pdo,
        $employeeId,
        "Technician Comment",
        "Your technician added a new comment.",
        $ticketId,
        'ticket'
    );
}

setFlashMessage(
    'success',
    'Comment added successfully.'
);

redirect(
    BASE_URL .
    "technician/ticket_view.php?id=" .
    $ticketId
);
