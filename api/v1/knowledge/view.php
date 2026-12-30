<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

requireApiAuth($pdo);

$articleId = (int) ($_GET['id'] ?? 0);
if ($articleId <= 0) {
    apiResponse(false, 'Invalid article ID.', null, 400);
}

$stmt = $pdo->prepare("
    SELECT id, title, summary, content, category, created_at
    FROM knowledge_base
    WHERE id = ? AND status = 'published'
    LIMIT 1
");
$stmt->execute([$articleId]);
$article = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$article) {
    apiResponse(false, 'Knowledge article not found.', null, 404);
}

apiResponse(true, 'Knowledge article retrieved successfully.', ['article' => $article], 200);
