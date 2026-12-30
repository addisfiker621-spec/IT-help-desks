<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';

function apiResponse($success, $message, $data = null, $statusCode = 200)
{
    http_response_code($statusCode);
    $payload = [
        'success' => (bool) $success,
        'message' => $message,
    ];
    if ($data !== null) {
        $payload['data'] = $data;
    }
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    apiResponse(false, 'Method not allowed.', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    $input = $_POST;
}

$username = trim((string) ($input['username'] ?? ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

if ($username === '' || $password === '') {
    apiResponse(false, 'Username and password are required.', null, 400);
}

$stmt = $pdo->prepare("
    SELECT id, name, email, password, role, status
    FROM users
    WHERE username = ? OR email = ?
    LIMIT 1
");
$stmt->execute([$username, $username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password'])) {
    apiResponse(false, 'Invalid username or password.', null, 401);
}

$token = bin2hex(random_bytes(32));
$expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));

$stmt = $pdo->prepare("
    INSERT INTO api_tokens (user_id, token, expires_at, created_at)
    VALUES (?, ?, ?, NOW())
");
$stmt->execute([$user['id'], $token, $expiresAt]);

apiResponse(true, 'Login successful.', [
    'token' => $token,
    'user' => [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'role' => $user['role'],
        'email' => $user['email'],
    ],
    'expires_at' => $expiresAt,
], 200);
