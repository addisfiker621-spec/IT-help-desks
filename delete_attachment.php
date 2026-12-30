<?php

/**
 * =========================================================
 * DELETE ATTACHMENT HANDLER
 * =========================================================
 * 
 * Deletes ticket attachments with permission checks
 * 
 * Permission Rules:
 * - Employee: Only if ticket status is 'open' (before assignment)
 * - Technician: Cannot delete
 * - Admin: Can always delete
 */

require_once "config/config.php";
require_once "config/database.php";
require_once "includes/auth.php";
require_once "includes/functions.php";

try {
    // =====================================================
    // VERIFY LOGGED IN
    // =====================================================

    $userId = getUserId();
    $userRole = $_SESSION['user_role'] ?? '';

    if (!$userId) {
        http_response_code(401);
        exit(json_encode(['success' => false, 'message' => 'Unauthorized']));
    }

    // =====================================================
    // GET ATTACHMENT ID
    // =====================================================

    $attachmentId = (int) ($_POST['id'] ?? 0);

    if ($attachmentId <= 0) {
        http_response_code(400);
        exit(json_encode(['success' => false, 'message' => 'Invalid attachment ID']));
    }

    // =====================================================
    // FETCH ATTACHMENT AND TICKET
    // =====================================================

    $stmt = $pdo->prepare("
        SELECT
            ta.id,
            ta.ticket_id,
            ta.stored_name,
            t.employee_id,
            t.status
        FROM ticket_attachments ta
        JOIN tickets t ON ta.ticket_id = t.id
        WHERE ta.id = ?
        LIMIT 1
    ");

    $stmt->execute([$attachmentId]);
    $attachment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$attachment) {
        http_response_code(404);
        exit(json_encode(['success' => false, 'message' => 'Attachment not found']));
    }

    // =====================================================
    // VERIFY PERMISSION
    // =====================================================

    $canDelete = false;

    if ($userRole === 'admin') {
        // Admin can always delete
        $canDelete = true;
    } elseif ($userRole === 'employee') {
        // Employee can only delete if ticket is still 'open'
        // (before technician starts work)
        $canDelete = (
            $attachment['employee_id'] === $userId &&
            $attachment['status'] === 'open'
        );
    }

    if (!$canDelete) {
        http_response_code(403);
        exit(json_encode(['success' => false, 'message' => 'Permission denied']));
    }

    // =====================================================
    // DELETE FILE FROM DISK
    // =====================================================

    $uploadDir = __DIR__ . '/uploads/tickets';
    $filePath = $uploadDir . '/' . $attachment['stored_name'];

    if (file_exists($filePath) && is_file($filePath)) {
        if (!unlink($filePath)) {
            http_response_code(500);
            exit(json_encode(['success' => false, 'message' => 'Failed to delete file']));
        }
    }

    // =====================================================
    // DELETE DATABASE RECORD
    // =====================================================

    $stmt = $pdo->prepare("
        DELETE FROM ticket_attachments
        WHERE id = ?
    ");

    $stmt->execute([$attachmentId]);

    // =====================================================
    // LOG ACTIVITY
    // =====================================================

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
        $userId,
        'Attachment Deleted',
        "Deleted attachment from ticket #{$attachment['ticket_id']}"
    ]);

    // =====================================================
    // SUCCESS
    // =====================================================

    header('Content-Type: application/json');
    exit(json_encode([
        'success' => true,
        'message' => 'Attachment deleted successfully'
    ]));

} catch (Exception $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    exit(json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]));
}
