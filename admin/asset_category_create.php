<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('admin');

$returnUrl = $_GET['return'] ?? $_POST['return'] ?? 'admin/asset_create.php';
if (!is_string($returnUrl) || !str_starts_with($returnUrl, '/IT-HelpDesk/')) {
    $returnUrl = 'admin/asset_create.php';
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $icon = trim($_POST['icon'] ?? '');

    if ($name === '') {
        $error = 'Category name is required.';
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO asset_categories (name, icon) VALUES (?, ?)');
            $stmt->execute([$name, $icon !== '' ? $icon : null]);
            setFlashMessage('success', 'Asset category added successfully.');
            redirect(BASE_URL . ltrim($returnUrl, '/'));
        } catch (PDOException $e) {
            $error = $e->getCode() === '23000'
                ? 'A category with this name already exists.'
                : 'Unable to add the category.';
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/navbar.php";
require_once "../includes/sidebar.php";

?>

<main class="main-content">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-body p-4">
                    <h2 class="fw-bold mb-1">Add Asset Category</h2>
                    <p class="text-muted mb-4">Create a category for company assets.</p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="category-name">Category Name</label>
                            <input id="category-name" type="text" name="name" class="form-control" maxlength="100" required value="<?= e($_POST['name'] ?? '') ?>">
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold" for="category-icon">Icon</label>
                            <input id="category-icon" type="text" name="icon" class="form-control" maxlength="50" placeholder="e.g. Laptop" value="<?= e($_POST['icon'] ?? '') ?>">
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Add Category</button>
                            <a href="<?= BASE_URL . ltrim($returnUrl, '/') ?>" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once "../includes/footer.php"; ?>