<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

$user = requireApiAuth($pdo);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $role = $user['role'];

    if ($role === 'admin') {
        $stmt = $pdo->query("
            SELECT t.*, c.name AS category_name, u.name AS employee_name
            FROM tickets t
            LEFT JOIN categories c ON c.id = t.category_id
            LEFT JOIN users u ON u.id = t.employee_id
            ORDER BY t.created_at DESC
        ");
    } elseif ($role === 'technician') {
        $stmt = $pdo->prepare("
            SELECT t.*, c.name AS category_name, u.name AS employee_name
            FROM tickets t
            LEFT JOIN categories c ON c.id = t.category_id
            LEFT JOIN users u ON u.id = t.employee_id
            WHERE t.technician_id = ?
            ORDER BY t.created_at DESC
        ");
        $stmt->execute([$user['id']]);
    } else {
        $stmt = $pdo->prepare("
            SELECT t.*, c.name AS category_name, u.name AS employee_name
            FROM tickets t
            LEFT JOIN categories c ON c.id = t.category_id
            LEFT JOIN users u ON u.id = t.employee_id
            WHERE t.employee_id = ?
            ORDER BY t.created_at DESC
        ");
        $stmt->execute([$user['id']]);
    }

    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    apiResponse(true, 'Tickets retrieved successfully.', ['tickets' => $tickets], 200);
}

if ($method === 'POST') {
    requireAnyRole($pdo, ['employee', 'admin']);

    $data = validateJsonBody();
    $subject = trim((string) ($data['subject'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    $priority = strtolower((string) ($data['priority'] ?? ''));
    $categoryId = (int) ($data['category'] ?? $data['category_id'] ?? 0);

    if ($subject === '' || $description === '' || $categoryId <= 0 || !in_array($priority, ['low', 'medium', 'high', 'critical'], true)) {
        apiResponse(false, 'Subject, description, valid priority, and category are required.', null, 422);
    }

    $ticketNumber = 'HD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

    $stmt = $pdo->prepare("
        INSERT INTO tickets (ticket_number, employee_id, category_id, subject, description, priority, status, auto_assigned)
        VALUES (?, ?, ?, ?, ?, ?, 'open', 0)
    ");
    $stmt->execute([$ticketNumber, $user['id'], $categoryId, $subject, $description, $priority]);
    $ticketId = $pdo->lastInsertId();

    apiResponse(true, 'Ticket created successfully.', ['ticket_id' => (int) $ticketId, 'ticket_number' => $ticketNumber], 201);
}

apiResponse(false, 'Method not allowed.', null, 405);
