<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../helpers.php';

requireApiAuth($pdo);

$search = trim((string) ($_GET['q'] ?? ''));

if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT id, title, summary, content, category, created_at
        FROM knowledge_base
        WHERE status = 'published'
        AND (title LIKE ? OR summary LIKE ? OR content LIKE ?)
        ORDER BY created_at DESC
    ");
    $term = '%' . $search . '%';
    $stmt->execute([$term, $term, $term]);
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    apiResponse(true, 'Knowledge base search completed.', ['articles' => $articles], 200);
}

$stmt = $pdo->query("
    SELECT id, title, summary, content, category, created_at
    FROM knowledge_base
    WHERE status = 'published'
    ORDER BY created_at DESC
    LIMIT 20
");
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

apiResponse(true, 'Knowledge base articles retrieved successfully.', ['articles' => $articles], 200);
