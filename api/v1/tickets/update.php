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

$data = validateJsonBody();

$stmt = $pdo->prepare("SELECT id, technician_id, status FROM tickets WHERE id = ? LIMIT 1");
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    apiResponse(false, 'Ticket not found.', null, 404);
}

if ($user['role'] === 'technician' && (int) $ticket['technician_id'] !== $user['id']) {
    apiResponse(false, 'Forbidden.', null, 403);
}

$updates = [];
$values = [];

if (isset($data['status'])) {
    $status = strtolower((string) $data['status']);
    if (!in_array($status, ['open', 'assigned', 'in_progress', 'waiting_user', 'resolved', 'closed'], true)) {
        apiResponse(false, 'Invalid status value.', null, 422);
    }
    $updates[] = 'status = ?';
    $values[] = $status;
}

if (isset($data['priority'])) {
    $priority = strtolower((string) $data['priority']);
    if (!in_array($priority, ['low', 'medium', 'high', 'critical'], true)) {
        apiResponse(false, 'Invalid priority value.', null, 422);
    }
    $updates[] = 'priority = ?';
    $values[] = $priority;
}

if (isset($data['category_id'])) {
    $categoryId = (int) $data['category_id'];
    if ($categoryId <= 0) {
        apiResponse(false, 'Invalid category.', null, 422);
    }
    $updates[] = 'category_id = ?';
    $values[] = $categoryId;
}

if (isset($data['notes'])) {
    $updates[] = 'notes = ?';
    $values[] = trim((string) $data['notes']);
}

if (empty($updates)) {
    apiResponse(false, 'No valid fields to update.', null, 400);
}

$updates[] = 'updated_at = NOW()';
$values[] = $ticketId;

$sql = 'UPDATE tickets SET ' . implode(', ', $updates) . ' WHERE id = ?';
$stmt = $pdo->prepare($sql);
$stmt->execute($values);

apiResponse(true, 'Ticket updated successfully.', ['ticket_id' => $ticketId], 200);
