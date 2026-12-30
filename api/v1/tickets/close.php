<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

$user = requireAnyRole($pdo, ['admin', 'technician']);
$ticketId = (int) ($GLOBALS['routeParams']['id'] ?? 0);

if ($ticketId <= 0) {
    apiResponse(false, 'Invalid ticket ID.', null, 400);
}

$stmt = $pdo->prepare("SELECT id, technician_id, status FROM tickets WHERE id = ? LIMIT 1");
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    apiResponse(false, 'Ticket not found.', null, 404);
}

if ($user['role'] === 'technician' && (int) $ticket['technician_id'] !== $user['id']) {
    apiResponse(false, 'Forbidden.', null, 403);
}

$stmt = $pdo->prepare("UPDATE tickets SET status = 'closed', updated_at = NOW(), closed_at = NOW() WHERE id = ?");
$stmt->execute([$ticketId]);

apiResponse(true, 'Ticket closed successfully.', ['ticket_id' => $ticketId], 200);
