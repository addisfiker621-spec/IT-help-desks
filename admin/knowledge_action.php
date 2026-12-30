<?php

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('admin');

$articleId = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$actions = ['publish' => ['published', 'Article published.'], 'unpublish' => ['unpublished', 'Article unpublished.'], 'delete' => [null, 'Article deleted.']];

if ($articleId <= 0 || !isset($actions[$action])) {
    setFlashMessage('danger', 'Invalid knowledge-base action.');
    redirect(BASE_URL . 'admin/knowledge.php');
}

if ($action === 'delete') {
    $stmt = $pdo->prepare('DELETE FROM knowledge_base WHERE id = ?');
    $stmt->execute([$articleId]);
} else {
    $stmt = $pdo->prepare("UPDATE knowledge_base SET status = ?, published_at = CASE WHEN ? = 'published' THEN COALESCE(published_at, NOW()) ELSE published_at END, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$actions[$action][0], $actions[$action][0], $articleId]);
}

setFlashMessage('success', $actions[$action][1]);
redirect(BASE_URL . 'admin/knowledge.php');