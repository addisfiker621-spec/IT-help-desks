<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

$user = requireApiAuth($pdo);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->prepare("
        SELECT id, title, message, link, is_read, created_at
        FROM notifications
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$user['id']]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    apiResponse(true, 'Notifications retrieved successfully.', ['notifications' => $notifications], 200);
}

if ($method === 'PATCH') {
    $raw = json_decode(file_get_contents('php://input'), true);
    $notificationId = (int) ($raw['id'] ?? 0);

    if ($notificationId <= 0) {
        apiResponse(false, 'Invalid notification ID.', null, 400);
    }

    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->execute([$notificationId, $user['id']]);

    apiResponse(true, 'Notification marked as read.', ['notification_id' => $notificationId], 200);
}

apiResponse(false, 'Method not allowed.', null, 405);
