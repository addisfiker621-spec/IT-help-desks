<?php

/**
 * =========================================================
 * ATTACHMENT DISPLAY HELPERS
 * =========================================================
 */

/**
 * Get icon for file type
 */
function getFileIcon($filename)
{
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    $icons = [
        'pdf' => '📄',
        'doc' => '📝',
        'docx' => '📝',
        'xls' => '📊',
        'xlsx' => '📊',
        'jpg' => '🖼',
        'jpeg' => '🖼',
        'png' => '🖼',
        'gif' => '🖼',
        'bmp' => '🖼',
        'zip' => '📦',
        'rar' => '📦',
        'txt' => '📄',
        'csv' => '📊'
    ];

    return $icons[$extension] ?? '📎';
}

/**
 * Get attachment display HTML
 */
function displayTicketAttachments(
    PDO $pdo,
    int $ticketId,
    string $userRole = '',
    int $userId = 0,
    string $ticketStatus = ''
)
{
    $stmt = $pdo->prepare("
        SELECT
            ta.id,
            ta.original_name,
            ta.file_size,
            ta.file_type,
            ta.file_path,
            ta.created_at,
            t.employee_id
        FROM ticket_attachments ta
        JOIN tickets t ON ta.ticket_id = t.id
        WHERE ta.ticket_id = ?
        ORDER BY ta.created_at DESC
    ");

    $stmt->execute([$ticketId]);
    $attachments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($attachments)) {
        return '';
    }

    $html = '<div class="attachment-section mt-4">';
    $html .= '<h6 class="fw-semibold mb-3">Attachments</h6>';
    $html .= '<div class="list-group">';

    foreach ($attachments as $attachment) {
        $fileSize = formatBytes($attachment['file_size']);
        $icon = getFileIcon($attachment['original_name']);
        $attachmentId = (int) $attachment['id'];
        $fileType = strtolower((string) ($attachment['file_type'] ?? ''));
        $filePath = (string) ($attachment['file_path'] ?? '');
        $displayPath = $filePath !== '' ? BASE_URL . 'uploads/' . ltrim($filePath, '/') : BASE_URL . 'uploads/tickets/' . rawurlencode($attachment['original_name']);
        $isImage = $fileType !== '' && str_starts_with($fileType, 'image/')
            || preg_match('/\.(jpg|jpeg|png|gif|bmp|webp)$/i', $attachment['original_name']) === 1;

        // Check if user can delete this attachment
        $canDelete = false;
        if ($userRole === 'admin') {
            $canDelete = true;
        } elseif ($userRole === 'employee' && $ticketStatus === 'open') {
            $canDelete = ($attachment['employee_id'] === $userId);
        }

        $html .= '<div class="list-group-item">';
        $html .= '<div class="d-flex justify-content-between align-items-start gap-3">';
        $html .= '<div class="flex-grow-1">';

        if ($isImage) {
            $html .= '<div class="mb-3">';
            $html .= '<img src="' . e($displayPath) . '" alt="' . e($attachment['original_name']) . '" style="max-width: 220px; max-height: 180px; object-fit: cover; border-radius: 10px; border: 1px solid #e5e7eb; background: #f8fafc;" />';
            $html .= '</div>';
        }

        $html .= '<div>';
        $html .= '<span class="me-2">' . $icon . '</span>';
        $html .= '<strong>' . e($attachment['original_name']) . '</strong>';
        $html .= '<small class="text-muted d-block">' . $fileSize . ' · ' .
                 date('M d, Y H:i', strtotime($attachment['created_at'])) . '</small>';
        $html .= '</div>';
        $html .= '</div>';

        $html .= '<div class="d-flex gap-2 flex-wrap">';
        $html .= '<a href="' . e($displayPath) . '" target="_blank" rel="noopener" class="btn btn-sm btn-primary">📥 Open</a>';

        if ($canDelete) {
            $html .= '<button type="button" class="btn btn-sm btn-danger delete-attachment"';
            $html .= ' data-id="' . $attachmentId . '">🗑 Delete</button>';
        }

        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';
    }

    $html .= '</div>';
    $html .= '</div>';

    if (strpos($html, 'delete-attachment') !== false) {
        $html .= '<script>';
        $html .= 'document.querySelectorAll(".delete-attachment").forEach(btn => {';
        $html .= '  btn.addEventListener("click", async function() {';
        $html .= '    if (!confirm("Delete this attachment?")) return;';
        $html .= '    const attachmentId = this.dataset.id;';
        $html .= '    try {';
        $html .= '      const response = await fetch("' . BASE_URL . 'delete_attachment.php", {';
        $html .= '        method: "POST",';
        $html .= '        headers: { "Content-Type": "application/x-www-form-urlencoded" },';
        $html .= '        body: "id=" + attachmentId';
        $html .= '      });';
        $html .= '      const data = await response.json();';
        $html .= '      if (data.success) {';
        $html .= '        this.closest(".list-group-item").remove();';
        $html .= '        alert("Attachment deleted");';
        $html .= '      } else {';
        $html .= '        alert("Error: " + data.message);';
        $html .= '      }';
        $html .= '    } catch (error) {';
        $html .= '      alert("Delete failed: " + error.message);';
        $html .= '    }';
        $html .= '  });';
        $html .= '});';
        $html .= '</script>';
    }

    return $html;
}

/**
 * Format bytes to readable format
 */
function formatBytes($bytes)
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));

    return round($bytes, 2) . ' ' . $units[$pow];
}

/**
 * Get total storage used
 */
function getStorageUsed(PDO $pdo)
{
    $stmt = $pdo->query("
        SELECT
            SUM(file_size) as total_size,
            COUNT(id) as total_files,
            AVG(file_size) as avg_size
        FROM ticket_attachments
    ");

    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    return [
        'total_bytes' => (int) ($result['total_size'] ?? 0),
        'total_files' => (int) ($result['total_files'] ?? 0),
        'avg_bytes' => (int) ($result['avg_size'] ?? 0),
        'total_display' => formatBytes($result['total_size'] ?? 0),
        'avg_display' => formatBytes($result['avg_size'] ?? 0)
    ];
}
