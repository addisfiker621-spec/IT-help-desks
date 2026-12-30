<?php

/**
 * =========================================================
 * ATTACHMENT DOWNLOAD HANDLER
 * =========================================================
 * 
 * Secure download endpoint with:
 * - Authentication check
 * - Permission verification
 * - File delivery
 */

require_once "config/config.php";
require_once "config/database.php";
require_once "includes/auth.php";
require_once "includes/functions.php";

try {
    // =====================================================
    // VERIFY LOGGED IN
    // =====================================================

    if (!getUserId()) {
        http_response_code(401);
        exit('Unauthorized');
    }

    // =====================================================
    // GET ATTACHMENT ID
    // =====================================================

    $attachmentId = (int) ($_GET['id'] ?? 0);

    if ($attachmentId <= 0) {
        http_response_code(400);
        exit('Invalid attachment ID');
    }

    // =====================================================
    // FETCH ATTACHMENT
    // =====================================================

    $stmt = $pdo->prepare("
        SELECT
            ta.id,
            ta.ticket_id,
            ta.stored_name,
            ta.original_name,
            ta.file_size,
            ta.file_type,
            t.employee_id,
            t.technician_id
        FROM ticket_attachments ta
        JOIN tickets t ON ta.ticket_id = t.id
        WHERE ta.id = ?
        LIMIT 1
    ");

    $stmt->execute([$attachmentId]);
    $attachment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$attachment) {
        http_response_code(404);
        exit('Attachment not found');
    }

    // =====================================================
    // VERIFY PERMISSION
    // =====================================================

    $userId = (int) getUserId();
    $userRole = $_SESSION['user_role'] ?? '';
    $hasPermission = false;

    if ($userRole === 'admin') {
        // Admin can download anything
        $hasPermission = true;
    } elseif ($userRole === 'employee') {
        // Employee can only download from own tickets
        $hasPermission = ($attachment['employee_id'] === $userId);
    } elseif ($userRole === 'technician') {
        // Technician can only download from assigned tickets
        $hasPermission = ($attachment['technician_id'] === $userId);
    }

    if (!$hasPermission) {
        http_response_code(403);
        exit('Access denied');
    }

    // =====================================================
    // BUILD FILE PATH
    // =====================================================

    $uploadDir = __DIR__ . '/uploads/tickets';
    $filePath = $uploadDir . '/' . $attachment['stored_name'];

    if (!file_exists($filePath) || !is_file($filePath)) {
        http_response_code(404);
        exit('File not found on server');
    }

    // =====================================================
    // SEND FILE
    // =====================================================

    header('Content-Type: ' . $attachment['file_type']);
    header('Content-Length: ' . $attachment['file_size']);
    header('Content-Disposition: attachment; filename="' .
           addslashes($attachment['original_name']) . '"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    readfile($filePath);
    exit;

} catch (Exception $e) {
    http_response_code(500);
    exit('Download error: ' . $e->getMessage());
}
