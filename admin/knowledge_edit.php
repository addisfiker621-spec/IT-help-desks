<?php

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('admin');

$articleId = (int) ($_GET['id'] ?? 0);
$article = ['title' => '', 'summary' => '', 'content' => '', 'category' => 'Network', 'status' => 'draft'];

if ($articleId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM knowledge_base WHERE id = ? LIMIT 1');
    $stmt->execute([$articleId]);
    $article = $stmt->fetch(PDO::FETCH_ASSOC) ?: $article;
}

$categories = ['Network', 'Printer', 'Windows', 'Email', 'Hardware', 'Software'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $summary = trim((string) ($_POST['summary'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    $status = in_array($_POST['status'] ?? 'draft', ['draft', 'pending', 'published', 'unpublished'], true) ? $_POST['status'] : 'draft';

    if ($title === '' || $content === '' || !in_array($category, $categories, true)) {
        $error = 'Title, content, and a valid category are required.';
    } elseif ($articleId > 0) {
        $stmt = $pdo->prepare("UPDATE knowledge_base SET title = ?, summary = ?, content = ?, category = ?, status = ?, published_at = CASE WHEN ? = 'published' THEN COALESCE(published_at, NOW()) ELSE published_at END, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$title, $summary, $content, $category, $status, $status, $articleId]);
        setFlashMessage('success', 'Knowledge article updated.');
        redirect(BASE_URL . 'admin/knowledge.php');
    } else {
        $stmt = $pdo->prepare("INSERT INTO knowledge_base (title, summary, content, category, author_id, status, published_at) VALUES (?, ?, ?, ?, ?, ?, CASE WHEN ? = 'published' THEN NOW() ELSE NULL END)");
        $stmt->execute([$title, $summary, $content, $category, getUserId(), $status, $status]);
        setFlashMessage('success', 'Knowledge article created.');
        redirect(BASE_URL . 'admin/knowledge.php');
    }
}

require_once '../includes/header.php';
require_once '../includes/navbar.php';
require_once '../includes/sidebar.php';
?>
<main class="main-content">
    <div class="mb-4"><h2 class="fw-bold mb-1"><?= $articleId ? 'Edit Knowledge Article' : 'Create Knowledge Article' ?></h2><p class="text-muted mb-0">Published articles are visible to employees.</p></div>
    <?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="POST" class="card dashboard-card"><div class="card-body p-4">
        <div class="mb-3"><label class="form-label fw-semibold">Title</label><input name="title" class="form-control" value="<?= e($article['title']) ?>" required></div>
        <div class="mb-3"><label class="form-label fw-semibold">Summary</label><textarea name="summary" class="form-control" rows="2"><?= e($article['summary']) ?></textarea></div>
        <div class="row g-3"><div class="col-md-6"><label class="form-label fw-semibold">Category</label><select name="category" class="form-select" required><?php foreach ($categories as $itemCategory): ?><option value="<?= e($itemCategory) ?>" <?= $article['category'] === $itemCategory ? 'selected' : '' ?>><?= e($itemCategory) ?></option><?php endforeach; ?></select></div><div class="col-md-6"><label class="form-label fw-semibold">Status</label><select name="status" class="form-select"><option value="draft" <?= $article['status'] === 'draft' ? 'selected' : '' ?>>Draft</option><option value="pending" <?= $article['status'] === 'pending' ? 'selected' : '' ?>>Pending approval</option><option value="published" <?= $article['status'] === 'published' ? 'selected' : '' ?>>Published</option><option value="unpublished" <?= $article['status'] === 'unpublished' ? 'selected' : '' ?>>Unpublished</option></select></div></div>
        <div class="mt-3 mb-4"><label class="form-label fw-semibold">Article Content</label><textarea name="content" class="form-control" rows="12" required><?= e($article['content']) ?></textarea></div>
        <button class="btn btn-primary">Save Article</button> <a href="<?= BASE_URL ?>admin/knowledge.php" class="btn btn-outline-secondary">Cancel</a>
    </div></form>
</main>
<?php require_once '../includes/footer.php'; ?>