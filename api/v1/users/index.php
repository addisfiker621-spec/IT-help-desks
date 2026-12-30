<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

$user = requireApiAuth($pdo);

if ($user['role'] !== 'admin') {
    apiResponse(true, 'Current user profile retrieved successfully.', ['user' => $user], 200);
}

$stmt = $pdo->query("SELECT id, name, email, role, status, created_at FROM users ORDER BY name ASC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

apiResponse(true, 'Users retrieved successfully.', ['users' => $users], 200);
