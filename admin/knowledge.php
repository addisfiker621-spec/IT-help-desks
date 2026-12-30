<?php

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('admin');

$status = $_GET['status'] ?? 'all';
$allowedStatuses = ['all', 'draft', 'pending', 'published', 'unpublished'];
if (!in_array($status, $allowedStatuses, true)) $status = 'all';

$sql = "SELECT kb.*, u.name AS author_name, (SELECT COUNT(*) FROM knowledge_feedback kf WHERE kf.article_id = kb.id) AS feedback_count, (SELECT ROUND(AVG(kf.rating), 1) FROM knowledge_feedback kf WHERE kf.article_id = kb.id) AS average_rating FROM knowledge_base kb LEFT JOIN users u ON u.id = kb.author_id";
$params = [];
if ($status !== 'all') { $sql .= ' WHERE kb.status = ?'; $params[] = $status; }
$sql .= ' ORDER BY kb.updated_at DESC, kb.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';
?>
<main class="main-content">
    <?php displayFlashMessage(); ?>
    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-4">
        <div><h2 class="fw-bold mb-1">Knowledge Base Management</h2><p class="text-muted mb-0">Create, review, publish, and measure help articles.</p></div>
        <a href="<?= BASE_URL ?>admin/knowledge_edit.php" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i> Create Article</a>
    </div>
    <div class="btn-group mb-4" role="group" aria-label="Article status filter">
        <?php foreach ($allowedStatuses as $filter): ?><a class="btn btn-sm <?= $status === $filter ? 'btn-primary' : 'btn-outline-primary' ?>" href="?status=<?= e($filter) ?>"><?= e(ucfirst($filter)) ?></a><?php endforeach; ?>
    </div>
    <div class="card dashboard-card"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Article</th><th>Category</th><th>Author</th><th>Status</th><th>Views</th><th>Rating</th><th>Actions</th></tr></thead><tbody>
    <?php foreach ($articles as $article): ?><tr><td><strong><?= e($article['title']) ?></strong><small class="d-block text-muted"><?= e($article['summary']) ?></small></td><td><?= e($article['category']) ?></td><td><?= e($article['author_name'] ?: 'System') ?></td><td><span class="badge bg-<?= $article['status'] === 'published' ? 'success' : ($article['status'] === 'pending' ? 'warning' : 'secondary') ?>"><?= e(ucfirst($article['status'])) ?></span></td><td><?= (int) $article['view_count'] ?></td><td><?= e($article['average_rating'] ?? '—') ?> (<?= (int) $article['feedback_count'] ?>)</td><td><a href="<?= BASE_URL ?>admin/knowledge_edit.php?id=<?= (int) $article['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a> <form method="POST" action="<?= BASE_URL ?>admin/knowledge_action.php" class="d-inline"><input type="hidden" name="id" value="<?= (int) $article['id'] ?>"><button class="btn btn-sm btn-outline-danger" name="action" value="delete" onclick="return confirm('Delete this article?')">Delete</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div></div></div>
</main>
<?php require_once '../includes/footer.php'; ?>