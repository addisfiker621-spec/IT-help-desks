<?php

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('technician');

$stmt = $pdo->prepare("SELECT * FROM knowledge_base WHERE author_id = ? ORDER BY updated_at DESC, created_at DESC");
$stmt->execute([getUserId()]);
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';
?>
<main class="main-content">
    <?php displayFlashMessage(); ?>
    <div class="d-flex justify-content-between align-items-center gap-3 flex-wrap mb-4"><div><h2 class="fw-bold mb-1">My Knowledge Articles</h2><p class="text-muted mb-0">Create drafts and submit useful solutions for approval.</p></div><a href="<?= BASE_URL ?>technician/knowledge_edit.php" class="btn btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i> Create Article</a></div>
    <div class="card dashboard-card"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Title</th><th>Category</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach ($articles as $article): ?><tr><td><strong><?= e($article['title']) ?></strong><small class="d-block text-muted"><?= e($article['summary']) ?></small></td><td><?= e($article['category']) ?></td><td><span class="badge bg-<?= $article['status'] === 'published' ? 'success' : ($article['status'] === 'pending' ? 'warning' : 'secondary') ?>"><?= e(ucfirst($article['status'])) ?></span></td><td><a href="<?= BASE_URL ?>technician/knowledge_edit.php?id=<?= (int) $article['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a></td></tr><?php endforeach; ?></tbody></table></div></div></div>
</main>
<?php require_once '../includes/footer.php'; ?>