<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

requireApiAuth($pdo);

$stmt = $pdo->query("SELECT id, name, icon, status FROM categories WHERE status = 'active' ORDER BY name ASC");
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

apiResponse(true, 'Categories retrieved successfully.', ['categories' => $categories], 200);
