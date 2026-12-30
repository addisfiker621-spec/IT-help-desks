<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../api/v1/helpers.php';

$token = getBearerToken();
if (!$token) {
    apiResponse(false, 'Unauthorized.', null, 401);
}

$stmt = $pdo->prepare("DELETE FROM api_tokens WHERE token = ?");
$stmt->execute([$token]);

apiResponse(true, 'Logged out successfully.', null, 200);
