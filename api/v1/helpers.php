<?php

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

function getBearerToken(): ?string
{
    $headers = getallheaders();
    $header = $headers['Authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';

    if (preg_match('/Bearer\s+(\S+)/i', $header, $matches)) {
        return $matches[1];
    }

    return null;
}

function getApiUser(PDO $pdo): ?array
{
    $token = getBearerToken();
    if (!$token) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.email, u.role, u.status, t.token, t.expires_at, t.last_used_at
        FROM api_tokens t
        INNER JOIN users u ON u.id = t.user_id
        WHERE t.token = ?
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return null;
    }

    if ($user['status'] !== 'active') {
        return null;
    }

    if (!empty($user['expires_at']) && strtotime($user['expires_at']) < time()) {
        $pdo->prepare("DELETE FROM api_tokens WHERE token = ?")->execute([$token]);
        return null;
    }

    $pdo->prepare("UPDATE api_tokens SET last_used_at = NOW() WHERE token = ?")->execute([$token]);

    return [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

function requireApiAuth(PDO $pdo): array
{
    $user = getApiUser($pdo);
    if (!$user) {
        apiResponse(false, 'Unauthorized.', null, 401);
    }
    return $user;
}

function requireAnyRole(PDO $pdo, array $roles): array
{
    $user = requireApiAuth($pdo);
    if (!in_array($user['role'], $roles, true)) {
        apiResponse(false, 'Forbidden.', null, 403);
    }
    return $user;
}

function validateJsonBody(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    if (!is_array($data)) {
        apiResponse(false, 'Invalid JSON body.', null, 400);
    }

    return $data;
}

function logApiRequest(PDO $pdo, int $userId, string $method, string $endpoint, int $statusCode): void
{
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt = $pdo->prepare("
            INSERT INTO api_logs (user_id, method, endpoint, ip_address, status_code, created_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$userId, $method, $endpoint, $ip, $statusCode]);
    } catch (Throwable $e) {
        error_log('API log failed: ' . $e->getMessage());
    }
}

function enforceRateLimit(PDO $pdo, string $endpoint, string $ipAddress, int $limit = 100, int $windowSeconds = 60): void
{
    try {
        $stmt = $pdo->prepare("
            DELETE FROM api_rate_limits
            WHERE ip_address = ?
              AND endpoint = ?
              AND created_at < NOW() - INTERVAL ? SECOND
        ");
        $stmt->execute([$ipAddress, $endpoint, $windowSeconds]);

        $stmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM api_rate_limits
            WHERE ip_address = ?
              AND endpoint = ?
              AND created_at >= NOW() - INTERVAL ? SECOND
        ");
        $stmt->execute([$ipAddress, $endpoint, $windowSeconds]);
        $count = (int) $stmt->fetchColumn();

        if ($count >= $limit) {
            http_response_code(429);
            echo json_encode([
                'success' => false,
                'message' => 'Rate limit exceeded. Please try again later.'
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;
        }

        $insert = $pdo->prepare("
            INSERT INTO api_rate_limits (ip_address, endpoint, created_at)
            VALUES (?, ?, NOW())
        ");
        $insert->execute([$ipAddress, $endpoint]);
    } catch (Throwable $e) {
        error_log('Rate limit check failed: ' . $e->getMessage());
    }
}
