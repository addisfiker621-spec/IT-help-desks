<?php
function createNotification(
    PDO $pdo,
    int $userId,
    string $title,
    string $message,
    ?int $ticketId = null,
    string $type = 'system'
){
    $stmt = $pdo->prepare("
        INSERT INTO notifications
        (
            user_id,
            ticket_id,
            title,
            message,
            type
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?
        )
    ");
    return $stmt->execute([
        $userId,
        $ticketId,
        $title,
        $message,
        $type
    ]);
}