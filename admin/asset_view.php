<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";
require_once "../includes/asset_helpers.php";

requireRole('admin');

$assetId = (int) ($_GET['id'] ?? 0);

if ($assetId <= 0) {
    redirect(BASE_URL . "admin/assets.php");
}

$asset = getAssetById($pdo, $assetId);

if (!$asset) {
    setFlashMessage('danger', 'Asset not found.');
    redirect(BASE_URL . "admin/assets.php");
}

$ticketHistory = getAssetTicketHistory($pdo, $assetId);
$assignmentHistory = getAssetAssignmentHistory($pdo, $assetId);

require_once "../includes/header.php";
require_once "../includes/navbar.php";
require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold mb-1">
                <?= $asset['category_icon'] ?> <?= e($asset['asset_tag']) ?>
            </h2>
            <p class="text-muted mb-0"><?= e($asset['category_name']) ?></p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>admin/asset_edit.php?id=<?= $asset['id'] ?>" class="btn btn-warning">
                ✎ Edit
            </a>
            <a href="<?= BASE_URL ?>admin/assets.php" class="btn btn-outline-secondary">
                ← Back
            </a>
        </div>
    </div>

    <div class="row g-4">

        <!-- ASSET DETAILS -->
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Asset Information</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Asset Tag:</dt>
                        <dd class="col-sm-7"><strong><?= e($asset['asset_tag']) ?></strong></dd>

                        <dt class="col-sm-5">Category:</dt>
                        <dd class="col-sm-7"><?= $asset['category_icon'] ?> <?= e($asset['category_name']) ?></dd>

                        <dt class="col-sm-5">Model:</dt>
                        <dd class="col-sm-7"><?= e($asset['model'] ?? 'N/A') ?></dd>

                        <dt class="col-sm-5">Brand:</dt>
                        <dd class="col-sm-7"><?= e($asset['brand'] ?? 'N/A') ?></dd>

                        <dt class="col-sm-5">Serial Number:</dt>
                        <dd class="col-sm-7"><code><?= e($asset['serial_number'] ?? 'N/A') ?></code></dd>

                        <dt class="col-sm-5">Status:</dt>
                        <dd class="col-sm-7">
                            <?php if ($asset['status'] === 'active'): ?>
                                <span class="badge bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Retired</span>
                            <?php endif; ?>
                        </dd>

                        <dt class="col-sm-5">Location ID:</dt>
                        <dd class="col-sm-7"><?= e($asset['location_id'] ?? 'N/A') ?></dd>
                    </dl>
                </div>
            </div>
        </div>

        <!-- WARRANTY & DATES -->
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Warranty & Timeline</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Purchase Date:</dt>
                        <dd class="col-sm-7">
                            <?php if ($asset['purchase_date']): ?>
                                <?= date('M d, Y', strtotime($asset['purchase_date'])) ?>
                                <small class="text-muted">(<?= getAssetAge($asset['purchase_date']) ?> years old)</small>
                            <?php else: ?>
                                N/A
                            <?php endif; ?>
                        </dd>

                        <dt class="col-sm-5">Warranty Expires:</dt>
                        <dd class="col-sm-7">
                            <?php if ($asset['warranty_expiry']): ?>
                                <?= date('M d, Y', strtotime($asset['warranty_expiry'])) ?><br>
                                <?= getWarrantyStatus($asset['warranty_expiry']) ?>
                            <?php else: ?>
                                No warranty information
                            <?php endif; ?>
                        </dd>

                        <dt class="col-sm-5">Created:</dt>
                        <dd class="col-sm-7"><?= date('M d, Y H:i', strtotime($asset['created_at'])) ?></dd>

                        <dt class="col-sm-5">Assigned To:</dt>
                        <dd class="col-sm-7">
                            <?php if ($asset['employee_name']): ?>
                                <strong><?= e($asset['employee_name']) ?></strong><br>
                                <small class="text-muted"><?= e($asset['employee_email']) ?></small>
                            <?php else: ?>
                                <span class="text-muted">(Unassigned)</span>
                            <?php endif; ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

    </div>

    <!-- NOTES -->
    <?php if ($asset['notes']): ?>
        <div class="row g-4 mt-2">
            <div class="col-12">
                <div class="card dashboard-card">
                    <div class="card-header bg-light border-bottom">
                        <h5 class="mb-0">Notes</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-0"><?= nl2br(e($asset['notes'])) ?></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- TICKET HISTORY -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">📋 Ticket History (<?= count($ticketHistory) ?> tickets)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($ticketHistory)): ?>
                        <p class="text-muted text-center py-4">No tickets for this asset yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Ticket #</th>
                                        <th>Subject</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Technician</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ticketHistory as $ticket): ?>
                                        <tr>
                                            <td>
                                                <a href="<?= BASE_URL ?>admin/ticket_view.php?id=<?= $ticket['id'] ?>">
                                                    <?= e($ticket['ticket_number']) ?>
                                                </a>
                                            </td>
                                            <td><?= e($ticket['subject']) ?></td>
                                            <td>
                                                <span class="badge bg-<?php
                                                    echo match($ticket['status']) {
                                                        'open' => 'danger',
                                                        'assigned' => 'info',
                                                        'in_progress' => 'warning',
                                                        'resolved' => 'success',
                                                        default => 'secondary'
                                                    };
                                                ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $ticket['status'])) ?>
                                                </span>
                                            </td>
                                            <td><?= ucfirst($ticket['priority']) ?></td>
                                            <td><?= e($ticket['technician_name'] ?? '(Unassigned)') ?></td>
                                            <td><?= date('M d, Y', strtotime($ticket['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ASSIGNMENT HISTORY -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">👤 Assignment History</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($assignmentHistory)): ?>
                        <p class="text-muted text-center py-4">No assignment history.</p>
                    <?php else: ?>
                        <div class="timeline">
                            <?php foreach ($assignmentHistory as $assignment): ?>
                                <div class="timeline-item mb-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong><?= e($assignment['employee_name'] ?? 'Unassigned') ?></strong>
                                            <?php if ($assignment['employee_email']): ?>
                                                <div class="small text-muted"><?= e($assignment['employee_email']) ?></div>
                                            <?php endif; ?>
                                            <?php if ($assignment['notes']): ?>
                                                <div class="small text-muted mt-1"><?= e($assignment['notes']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-end small text-muted">
                                            <?= date('M d, Y', strtotime($assignment['assigned_date'])) ?>
                                            <?php if ($assignment['unassigned_date']): ?>
                                                <div>to <?= date('M d, Y', strtotime($assignment['unassigned_date'])) ?></div>
                                            <?php else: ?>
                                                <div class="text-success"><strong>Current</strong></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

</main>

<style>
.timeline-item {
    padding-left: 20px;
    border-left: 2px solid #dee2e6;
}

.timeline-item:last-child {
    border-left: none;
}
</style>

<?php require_once "../includes/footer.php"; ?>
