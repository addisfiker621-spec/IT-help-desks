<?php

require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

requireRole('technician');

$articleId = (int) ($_GET['id'] ?? 0);
$article = ['title' => '', 'summary' => '', 'content' => '', 'category' => 'Network', 'status' => 'draft'];
$stmt = $pdo->prepare('SELECT * FROM knowledge_base WHERE id = ? AND author_id = ? LIMIT 1');
$stmt->execute([$articleId, getUserId()]);
if ($articleId > 0) $article = $stmt->fetch(PDO::FETCH_ASSOC) ?: $article;
$categories = ['Network', 'Printer', 'Windows', 'Email', 'Hardware', 'Software'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string) ($_POST['title'] ?? ''));
    $summary = trim((string) ($_POST['summary'] ?? ''));
    $content = trim((string) ($_POST['content'] ?? ''));
    $category = trim((string) ($_POST['category'] ?? ''));
    $submit = isset($_POST['submit_for_approval']);
    $status = $submit ? 'pending' : 'draft';
    if ($title === '' || $content === '' || !in_array($category, $categories, true)) {
        $error = 'Title, content, and a valid category are required.';
    } elseif ($articleId > 0) {
        $stmt = $pdo->prepare("UPDATE knowledge_base SET title = ?, summary = ?, content = ?, category = ?, status = ?, updated_at = NOW() WHERE id = ? AND author_id = ?");
        $stmt->execute([$title, $summary, $content, $category, $status, $articleId, getUserId()]);
        setFlashMessage('success', $submit ? 'Your article was submitted successfully for administrator approval.' : 'Your article draft was saved successfully.');
        redirect(BASE_URL . 'technician/knowledge.php');
    } else {
        $stmt = $pdo->prepare("INSERT INTO knowledge_base (title, summary, content, category, author_id, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $summary, $content, $category, getUserId(), $status]);
        setFlashMessage('success', $submit ? 'Your article was created and submitted successfully for administrator approval.' : 'Your article was created successfully and saved as a draft.');
        redirect(BASE_URL . 'technician/knowledge.php');
    }
}

require_once '../includes/header.php'; require_once '../includes/navbar.php'; require_once '../includes/sidebar.php';
?>
<main class="main-content"><div class="mb-4"><h2 class="fw-bold mb-1"><?= $articleId ? 'Edit Article' : 'Create Article' ?></h2><p class="text-muted mb-0">Technician articles require administrator approval before publication.</p></div><?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><form method="POST" class="card dashboard-card"><div class="card-body p-4"><div class="mb-3"><label class="form-label fw-semibold">Title</label><input name="title" class="form-control" value="<?= e($article['title']) ?>" required></div><div class="mb-3"><label class="form-label fw-semibold">Summary</label><textarea name="summary" class="form-control" rows="2"><?= e($article['summary']) ?></textarea></div><div class="mb-3"><label class="form-label fw-semibold">Category</label><select name="category" class="form-select"><?php foreach ($categories as $itemCategory): ?><option value="<?= e($itemCategory) ?>" <?= $article['category'] === $itemCategory ? 'selected' : '' ?>><?= e($itemCategory) ?></option><?php endforeach; ?></select></div><div class="mb-4"><label class="form-label fw-semibold">Article Content</label><textarea name="content" class="form-control" rows="12" required><?= e($article['content']) ?></textarea></div><button name="save_draft" class="btn btn-outline-primary">Save Draft</button> <button name="submit_for_approval" class="btn btn-primary">Submit for Approval</button> <a href="<?= BASE_URL ?>technician/knowledge.php" class="btn btn-outline-secondary">Cancel</a></div></form></main>
<?php require_once '../includes/footer.php'; ?>