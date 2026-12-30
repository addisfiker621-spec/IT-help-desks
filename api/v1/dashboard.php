<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/helpers.php';

$user = requireApiAuth($pdo);

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS open_tickets
    FROM tickets
    WHERE employee_id = ? AND status != 'closed'
");
$stmt->execute([$user['id']]);
$openTickets = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS closed_tickets
    FROM tickets
    WHERE employee_id = ? AND status = 'closed'
");
$stmt->execute([$user['id']]);
$closedTickets = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM notifications
    WHERE user_id = ? AND is_read = 0
");
$stmt->execute([$user['id']]);
$notifications = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM assets
    WHERE assigned_to = ? AND status = 'active'
");
$stmt->execute([$user['id']]);
$assets = (int) $stmt->fetchColumn();

apiResponse(true, 'Dashboard loaded successfully.', [
    'open_tickets' => $openTickets,
    'closed_tickets' => $closedTickets,
    'notifications' => $notifications,
    'assigned_assets' => $assets,
], 200);
