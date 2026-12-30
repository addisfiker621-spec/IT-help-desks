<?php

/**
 * =========================================================
 * ATTACHMENT HANDLER
 * =========================================================
 * 
 * Handles:
 * - File validation
 * - Unique file naming
 * - File movement to uploads folder
 * - Database record creation
 */

class AttachmentHandler
{
    private $pdo;
    private $uploadDir;
    private $userId = 0;
    private $maxFileSize = 10485760; // 10 MB
    private $allowedExtensions = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx',
        'jpg', 'jpeg', 'png', 'gif', 'bmp',
        'zip', 'rar', 'txt', 'csv'
    ];
    private $mimeTypes = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'jpg' => ['image/jpeg', 'image/jpg'],
        'jpeg' => ['image/jpeg', 'image/jpg'],
        'png' => 'image/png',
        'gif' => 'image/gif',
        'bmp' => 'image/bmp',
        'zip' => 'application/zip',
        'rar' => 'application/x-rar-compressed',
        'txt' => 'text/plain',
        'csv' => 'text/csv'
    ];

    public function __construct(PDO $pdo, $uploadDir, $userId = 0)
    {
        $this->pdo = $pdo;
        $this->uploadDir = $uploadDir;
        $this->userId = (int) $userId;

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
    }

    /**
     * Process uploaded files
     */
    public function processUploads($ticketId, $uploadedFiles = null)
    {
        if ($uploadedFiles === null) {
            $uploadedFiles = $_FILES['attachments'] ?? [];
        }

        if (empty($uploadedFiles)) {
            return [];
        }

        // Handle single file
        if (!is_array($uploadedFiles['name'])) {
            $uploadedFiles = [
                'name' => [$uploadedFiles['name']],
                'type' => [$uploadedFiles['type']],
                'tmp_name' => [$uploadedFiles['tmp_name']],
                'error' => [$uploadedFiles['error']],
                'size' => [$uploadedFiles['size']]
            ];
        }

        $results = [];

        foreach ($uploadedFiles['name'] as $key => $filename) {
            $result = [
                'success' => false,
                'message' => '',
                'file_id' => null
            ];

            try {
                // =============================================
                // VALIDATE UPLOAD ERROR
                // =============================================

                if ($uploadedFiles['error'][$key] !== UPLOAD_ERR_OK) {
                    $result['message'] = $this->getUploadErrorMessage(
                        $uploadedFiles['error'][$key]
                    );
                    $results[] = $result;
                    continue;
                }

                // =============================================
                // VALIDATE FILE SIZE
                // =============================================

                if ($uploadedFiles['size'][$key] > $this->maxFileSize) {
                    $result['message'] = 'File is too large (max 10 MB).';
                    $results[] = $result;
                    continue;
                }

                // =============================================
                // VALIDATE FILE EXTENSION
                // =============================================

                $originalFilename = basename($uploadedFiles['name'][$key]);
                $fileExtension = strtolower(
                    pathinfo($originalFilename, PATHINFO_EXTENSION)
                );

                if (!in_array($fileExtension, $this->allowedExtensions, true)) {
                    $result['message'] = 'File type not allowed.';
                    $results[] = $result;
                    continue;
                }

                // =============================================
                // VALIDATE MIME TYPE
                // =============================================

                $fileMimeType = mime_content_type($uploadedFiles['tmp_name'][$key]);

                if (!$this->isValidMimeType($fileExtension, $fileMimeType)) {
                    $result['message'] = 'File MIME type does not match extension.';
                    $results[] = $result;
                    continue;
                }

                // =============================================
                // GENERATE UNIQUE FILE NAME
                // =============================================

                $uniqueFilename = $this->generateUniqueFilename($fileExtension);

                // =============================================
                // MOVE FILE
                // =============================================

                $destinationPath = $this->uploadDir . '/' . $uniqueFilename;

                if (!move_uploaded_file(
                    $uploadedFiles['tmp_name'][$key],
                    $destinationPath
                )) {
                    $result['message'] = 'Failed to move uploaded file.';
                    $results[] = $result;
                    continue;
                }

                // =============================================
                // SAVE TO DATABASE
                // =============================================

                $stmt = $this->pdo->prepare("
                    INSERT INTO ticket_attachments
                    (
                        ticket_id,
                        user_id,
                        original_name,
                        stored_name,
                        file_path,
                        file_type,
                        file_size
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?
                    )
                ");

                $stmt->execute([
                    $ticketId,
                    $this->userId,
                    $originalFilename,
                    $uniqueFilename,
                    'tickets/' . $uniqueFilename,
                    $fileMimeType,
                    $uploadedFiles['size'][$key]
                ]);

                $fileId = $this->pdo->lastInsertId();

                $result['success'] = true;
                $result['file_id'] = $fileId;
                $result['message'] = 'File uploaded successfully.';

            } catch (Exception $e) {
                $result['message'] = 'Error: ' . $e->getMessage();
            }

            $results[] = $result;
        }

        return $results;
    }

    /**
     * Generate unique filename
     */
    private function generateUniqueFilename($extension)
    {
        return bin2hex(random_bytes(12)) . '.' . $extension;
    }

    /**
     * Validate MIME type
     */
    private function isValidMimeType($extension, $mimeType)
    {
        if (!isset($this->mimeTypes[$extension])) {
            return false;
        }

        $allowed = $this->mimeTypes[$extension];

        if (is_array($allowed)) {
            return in_array($mimeType, $allowed, true);
        }

        return $mimeType === $allowed;
    }

    /**
     * Get upload error message
     */
    private function getUploadErrorMessage($errorCode)
    {
        $errors = [
            UPLOAD_ERR_INI_SIZE => 'File exceeds PHP limit.',
            UPLOAD_ERR_FORM_SIZE => 'File exceeds form limit.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temp directory.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file.',
            UPLOAD_ERR_EXTENSION => 'Upload stopped by extension.',
        ];

        return $errors[$errorCode] ?? 'Unknown upload error.';
    }
}
