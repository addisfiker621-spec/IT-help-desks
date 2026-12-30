<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";
require_once "../includes/notifications.php";

requireRole('admin');

$ticketId = (int) ($_POST['ticket_id'] ?? 0);

$technicianId = (int) ($_POST['technician_id'] ?? 0);

if ($ticketId <= 0 || $technicianId <= 0) {

    setFlashMessage(
        'danger',
        'Invalid ticket or technician.'
    );

    redirect(
        BASE_URL . "admin/tickets.php"
    );

}

// =========================================================
// VERIFY TECHNICIAN
// =========================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        name

    FROM users

    WHERE id = ?
    AND role = 'technician'
    AND status = 'active'

    LIMIT 1
");

$stmt->execute([$technicianId]);

$technician = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$technician) {

    setFlashMessage(
        'danger',
        'Selected technician is not available.'
    );

    redirect(
        BASE_URL .
        "admin/ticket_view.php?id=" .
        $ticketId
    );

}

// =========================================================
// VERIFY TICKET
// =========================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        ticket_number,
        status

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
// ASSIGN TICKET
// =========================================================

$stmt = $pdo->prepare("
    UPDATE tickets

    SET

        technician_id = ?,

        status = 'assigned',

        auto_assigned = 0,

        assigned_at = NOW(),

        updated_at = NOW()

    WHERE id = ?
");

$stmt->execute([
    $technicianId,
    $ticketId
]);

// =========================================================
// SEND NOTIFICATION
// =========================================================

createNotification(
    $pdo,
    $technicianId,
    "New Ticket Assigned",
    "Ticket {$ticket['ticket_number']} has been assigned to you.",
    $ticketId,
    'ticket'
);

// =========================================================
// ACTIVITY LOG
// =========================================================

$adminId = (int) getUserId();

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

    $adminId,

    'Ticket Assigned',

    "Ticket {$ticket['ticket_number']} assigned to {$technician['name']}"

]);

setFlashMessage(
    'success',
    "Ticket {$ticket['ticket_number']} assigned to {$technician['name']}."
);

redirect(
    BASE_URL .
    "admin/ticket_view.php?id=" .
    $ticketId
);
