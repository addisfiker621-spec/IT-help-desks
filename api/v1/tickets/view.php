<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

$user = requireApiAuth($pdo);
$ticketId = (int) ($GLOBALS['routeParams']['id'] ?? 0);

if ($ticketId <= 0) {
    apiResponse(false, 'Invalid ticket ID.', null, 400);
}

$stmt = $pdo->prepare("
    SELECT t.*, c.name AS category_name, e.name AS employee_name, tech.name AS technician_name
    FROM tickets t
    LEFT JOIN categories c ON c.id = t.category_id
    LEFT JOIN users e ON e.id = t.employee_id
    LEFT JOIN users tech ON tech.id = t.technician_id
    WHERE t.id = ?
    LIMIT 1
");
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    apiResponse(false, 'Ticket not found.', null, 404);
}

if ($user['role'] !== 'admin' && $user['role'] !== 'technician' && $ticket['employee_id'] !== $user['id']) {
    apiResponse(false, 'Forbidden.', null, 403);
}

if ($user['role'] === 'technician' && $ticket['technician_id'] != $user['id']) {
    apiResponse(false, 'Forbidden.', null, 403);
}

apiResponse(true, 'Ticket retrieved successfully.', ['ticket' => $ticket], 200);
