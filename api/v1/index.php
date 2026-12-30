<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

http_response_code(404);

echo json_encode([
    'success' => false,
    'message' => 'API endpoint not found.'
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
