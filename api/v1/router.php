<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';

require_once __DIR__ . '/helpers.php';

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$basePath = '/IT-HelpDesk';
if (strpos($requestPath, $basePath) === 0) {
    $requestPath = substr($requestPath, strlen($basePath));
}

$segments = array_values(array_filter(explode('/', $requestPath), 'strlen'));
$endpointKey = '/' . implode('/', $segments);
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
enforceRateLimit($pdo, $endpointKey ?: '/', $ipAddress, 100, 60);

// Normalize to api/v1 style
if (count($segments) >= 2 && $segments[0] === 'api' && $segments[1] === 'v1') {
    $route = array_slice($segments, 2);
} else {
    $route = $segments;
}

$GLOBALS['routeParams'] = [];

if (empty($route)) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'API endpoint not found.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

$first = $route[0] ?? '';
$second = $route[1] ?? '';
$third = $route[2] ?? '';
$fourth = $route[3] ?? '';

if ($first === 'auth' && $second === 'login') {
    require __DIR__ . '/auth/login.php';
    exit;
}

if ($first === 'auth' && $second === 'logout') {
    require __DIR__ . '/auth/logout.php';
    exit;
}

if ($first === 'dashboard') {
    require __DIR__ . '/dashboard.php';
    exit;
}

if ($first === 'tickets') {
    if (isset($route[1]) && is_numeric($route[1])) {
        $GLOBALS['routeParams']['id'] = (int) $route[1];
        if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
            require __DIR__ . '/tickets/update.php';
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'PATCH' && (isset($route[2]) && $route[2] === 'close')) {
            require __DIR__ . '/tickets/close.php';
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'PATCH' || $_SERVER['REQUEST_METHOD'] === 'DELETE') {
            require __DIR__ . '/tickets/close.php';
            exit;
        }
        require __DIR__ . '/tickets/view.php';
        exit;
    }
    require __DIR__ . '/tickets/index.php';
    exit;
}

if ($first === 'assets') {
    if (isset($route[1]) && is_numeric($route[1])) {
        $GLOBALS['routeParams']['id'] = (int) $route[1];
        require __DIR__ . '/assets/view.php';
        exit;
    }
    require __DIR__ . '/assets/index.php';
    exit;
}

if ($first === 'notifications') {
    require __DIR__ . '/notifications/index.php';
    exit;
}

if ($first === 'knowledge') {
    if (isset($route[1]) && $route[1] === 'search') {
        require __DIR__ . '/knowledge/index.php';
        exit;
    }
    if (isset($route[1]) && is_numeric($route[1])) {
        $GLOBALS['routeParams']['id'] = (int) $route[1];
        require __DIR__ . '/knowledge/view.php';
        exit;
    }
    require __DIR__ . '/knowledge/index.php';
    exit;
}

if ($first === 'categories') {
    require __DIR__ . '/categories/index.php';
    exit;
}

if ($first === 'users') {
    require __DIR__ . '/users/index.php';
    exit;
}

if ($first === 'reports') {
    require __DIR__ . '/reports/index.php';
    exit;
}

http_response_code(404);
echo json_encode(['success' => false, 'message' => 'API endpoint not found.'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
