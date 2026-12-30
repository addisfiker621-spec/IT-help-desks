<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";
require_once "../includes/asset_helpers.php";

requireRole('admin');

$assets = getAssets($pdo);
$statistics = getAssetStatistics($pdo);
$expiringWarranties = getExpiringWarranties($pdo, 30);

require_once "../includes/header.php";
require_once "../includes/navbar.php";
require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1"><?= t('Asset Inventory') ?></h2>
            <p class="text-muted mb-0"><?= t('Manage company equipment and devices') ?></p>
        </div>
        <a href="<?= BASE_URL ?>admin/asset_create.php" class="btn btn-primary">
            ➕ <?= t('Add Asset') ?>
        </a>
    </div>

    <!-- STATISTICS CARDS -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2"><?= t('Total Assets') ?></div>
                    <div class="h3 fw-bold text-primary"><?= $statistics['total'] ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2"><?= t('Active') ?></div>
                    <div class="h3 fw-bold text-success"><?= $statistics['active'] ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2"><?= t('Unassigned') ?></div>
                    <div class="h3 fw-bold text-warning"><?= $statistics['unassigned'] ?></div>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2"><?= t('Warranty Expiring') ?></div>
                    <div class="h3 fw-bold text-danger"><?= $statistics['expiring_warranty'] ?></div>
                </div>
            </div>
        </div>

    </div>

    <!-- EXPIRING WARRANTUES WARNING -->
    <?php if (!empty($expiringWarranties)): ?>
        <div class="alert alert-warning mb-4">
            <strong>⚠️ <?= t('Warranties Expiring Soon!') ?></strong>
            <p class="mb-2"><?= count($expiringWarranties) ?> <?= t('asset(s) have warranties expiring within 30 days.') ?></p>
            <div class="small">
                <?php foreach (array_slice($expiringWarranties, 0, 5) as $asset): ?>
                    <div>
                        <?= $asset['category_icon'] ?> <strong><?= e($asset['asset_tag']) ?></strong>
                        <?= t('expires') ?> <?= date('M d, Y', strtotime($asset['warranty_expiry'])) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- ASSETS TABLE -->
    <div class="card dashboard-card">
        <div class="card-header bg-light border-bottom">
                <h5 class="mb-0"><?= t('Assets') ?></h5>
        </div>
        <div class="card-body">
            <?php if (empty($assets)): ?>
                <p class="text-muted text-center py-4"><?= t('No assets yet.') ?> <a href="<?= BASE_URL ?>admin/asset_create.php"><?= t('Create one') ?></a>.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th><?= t('Tag') ?></th>
                                <th><?= t('Category') ?></th>
                                <th><?= t('Model') ?></th>
                                <th><?= t('Assigned To') ?></th>
                                <th><?= t('Warranty') ?></th>
                                <th><?= t('Actions') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assets as $asset): ?>
                                <tr>
                                    <td><strong><?= $asset['category_icon'] ?? '' ?> <?= e($asset['asset_tag']) ?></strong></td>
                                    <td><?= e($asset['category_name']) ?></td>
                                    <td><?= e($asset['model'] ?? 'N/A') ?></td>
                                    <td><?= e($asset['employee_name'] ?? '(Unassigned)') ?></td>
                                    <td><?= getWarrantyStatus($asset['warranty_expiry']) ?></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>admin/asset_view.php?id=<?= $asset['id'] ?>"
                                           class="btn btn-sm btn-info"><?= t('View') ?></a>
                                        <a href="<?= BASE_URL ?>admin/asset_edit.php?id=<?= $asset['id'] ?>"
                                           class="btn btn-sm btn-warning"><?= t('Edit') ?></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ASSETS BY CATEGORY -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                        <h5 class="mb-0"><?= t('Assets by Category') ?></h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($statistics['by_category'] as $category): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><?= e($category['name']) ?></span>
                                <span class="badge bg-primary"><?= $category['count'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

</main>

<?php require_once "../includes/footer.php"; ?>
