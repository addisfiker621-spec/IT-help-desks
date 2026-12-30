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

$newStatus =
    $_POST['status'] ?? '';

$allowedStatuses = [

    'assigned',
    'in_progress',
    'waiting_user',
    'resolved',
    'reopened'

];

if (
    $ticketId <= 0 ||
    !in_array(
        $newStatus,
        $allowedStatuses,
        true
    )
) {

    setFlashMessage(
        'danger',
        'Invalid request.'
    );

    redirect(
        BASE_URL .
        "technician/tickets.php"
    );

}

// =========================================================
// VERIFY OWNERSHIP
// =========================================================

$stmt = $pdo->prepare("
    SELECT

        id,
        ticket_number,
        status

    FROM tickets

    WHERE id = ?

    AND technician_id = ?

    LIMIT 1
");

$stmt->execute([
    $ticketId,
    $technicianId
]);

$ticket =
    $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {

    setFlashMessage(
        'danger',
        'You cannot modify this ticket.'
    );

    redirect(
        BASE_URL .
        "technician/tickets.php"
    );

}

// =========================================================
// UPDATE
// =========================================================

if ($newStatus === 'resolved') {

    $stmt = $pdo->prepare("
        UPDATE tickets

        SET

            status = ?,

            resolved_at = NOW(),

            updated_at = NOW()

        WHERE id = ?

        AND technician_id = ?
    ");

    $stmt->execute([

        $newStatus,
        $ticketId,
        $technicianId

    ]);

} else {

    $stmt = $pdo->prepare("
        UPDATE tickets

        SET

            status = ?,

            updated_at = NOW()

        WHERE id = ?

        AND technician_id = ?
    ");

    $stmt->execute([

        $newStatus,
        $ticketId,
        $technicianId

    ]);

}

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
        "Ticket Status Updated",
        "Your ticket status is now {$newStatus}.",
        $ticketId,
        'ticket'
    );
}

// =========================================================
// ACTIVITY LOG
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

    $technicianId,

    'Ticket Status Updated',

    "Ticket {$ticket['ticket_number']} changed from {$ticket['status']} to {$newStatus}"

]);

setFlashMessage(
    'success',
    'Ticket status updated successfully.'
);

redirect(
    BASE_URL .
    "technician/ticket_view.php?id=" .
    $ticketId
);
