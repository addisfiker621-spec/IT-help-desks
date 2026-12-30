<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

$user = requireApiAuth($pdo);
$assetId = (int) ($_GET['id'] ?? 0);

if ($assetId <= 0) {
    apiResponse(false, 'Invalid asset ID.', null, 400);
}

$stmt = $pdo->prepare("
    SELECT a.*, ac.name AS category_name, u.name AS employee_name
    FROM assets a
    LEFT JOIN asset_categories ac ON ac.id = a.category_id
    LEFT JOIN users u ON u.id = a.assigned_to
    WHERE a.id = ?
    LIMIT 1
");
$stmt->execute([$assetId]);
$asset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$asset) {
    apiResponse(false, 'Asset not found.', null, 404);
}

if ($user['role'] !== 'admin' && (int) ($asset['assigned_to'] ?? 0) !== (int) $user['id']) {
    apiResponse(false, 'Forbidden.', null, 403);
}

apiResponse(true, 'Asset retrieved successfully.', ['asset' => $asset], 200);
