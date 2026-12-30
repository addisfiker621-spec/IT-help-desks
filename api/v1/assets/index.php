<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

$user = requireApiAuth($pdo);

if ($user['role'] === 'admin' && isset($_GET['all'])) {
    $stmt = $pdo->query("
        SELECT a.*, ac.name AS category_name, u.name AS employee_name
        FROM assets a
        LEFT JOIN asset_categories ac ON ac.id = a.category_id
        LEFT JOIN users u ON u.id = a.assigned_to
        ORDER BY a.created_at DESC
    ");
    $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    apiResponse(true, 'All assets retrieved successfully.', ['assets' => $assets], 200);
}

$stmt = $pdo->prepare("
    SELECT a.*, ac.name AS category_name, u.name AS employee_name
    FROM assets a
    LEFT JOIN asset_categories ac ON ac.id = a.category_id
    LEFT JOIN users u ON u.id = a.assigned_to
    WHERE a.assigned_to = ? AND a.status = 'active'
    ORDER BY a.created_at DESC
");
$stmt->execute([$user['id']]);
$assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

apiResponse(true, 'Assigned assets retrieved successfully.', ['assets' => $assets], 200);
