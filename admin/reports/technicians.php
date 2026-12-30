<?php

require_once "../../config/config.php";
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/functions.php";
require_once "../../includes/report_helpers.php";

requireRole('admin');

$techPerformance = getTechnicianPerformance($pdo);
$techWorkload = getTechnicianWorkload($pdo);

require_once "../../includes/header.php";
require_once "../../includes/navbar.php";
require_once "../../includes/sidebar.php";

?>

<main class="main-content">

    <div class="mb-4">
        <h2 class="fw-bold mb-1">Technician Reports</h2>
        <p class="text-muted mb-0">Performance metrics and workload analysis</p>
    </div>

    <div class="row g-4">

        <!-- PERFORMANCE METRICS -->
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Performance Overview</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Technician</th>
                                    <th class="text-center">Tickets Assigned</th>
                                    <th class="text-center">Tickets Resolved</th>
                                    <th class="text-center">Resolution Rate</th>
                                    <th class="text-center">Avg Resolution Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($techPerformance as $tech): ?>
                                    <?php
                                    $total = $tech['assigned'] + $tech['resolved'];
                                    $rate = $total > 0 ? round(($tech['resolved'] / $total) * 100, 1) : 0;
                                    ?>
                                    <tr>
                                        <td><strong><?= e($tech['name']) ?></strong></td>
                                        <td class="text-center"><?= $tech['assigned'] ?></td>
                                        <td class="text-center"><span class="badge bg-success"><?= $tech['resolved'] ?></span></td>
                                        <td class="text-center">
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar <?= $rate >= 80 ? 'bg-success' : ($rate >= 60 ? 'bg-warning' : 'bg-danger') ?>"
                                                     role="progressbar" style="width: <?= $rate ?>%"
                                                     aria-valuenow="<?= $rate ?>" aria-valuemin="0" aria-valuemax="100">
                                                    <?= $rate ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center"><?= $tech['avg_hours'] ?>h <?= $tech['avg_minutes'] ?>m</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- CURRENT WORKLOAD -->
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Current Workload (Active Tickets)</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($techWorkload as $tech): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span><strong><?= e($tech['name']) ?></strong></span>
                                    <span class="badge bg-primary"><?= $tech['active'] ?> active</span>
                                </div>
                                <div class="progress mt-2" style="height: 8px;">
                                    <?php
                                    $maxWorkload = max(array_column($techWorkload, 'active'));
                                    $percentage = $maxWorkload > 0 ? ($tech['active'] / $maxWorkload) * 100 : 0;
                                    $barClass = $percentage >= 80 ? 'bg-danger' : ($percentage >= 60 ? 'bg-warning' : 'bg-success');
                                    ?>
                                    <div class="progress-bar <?= $barClass ?>" role="progressbar"
                                         style="width: <?= $percentage ?>%"
                                         aria-valuenow="<?= $tech['active'] ?>" aria-valuemin="0"
                                         aria-valuemax="<?= $maxWorkload ?>">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- SATISFACTION SCORES -->
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Customer Satisfaction Scores</h5>
                </div>
                <div class="card-body">
                    <?php
                    $satisfaction = getCustomerSatisfaction($pdo);
                    if (!empty($satisfaction['by_technician'])): ?>
                        <div class="list-group">
                            <?php foreach ($satisfaction['by_technician'] as $tech): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?= e($tech['name']) ?></strong>
                                        <small class="text-muted d-block"><?= $tech['rated'] ?> ratings</small>
                                    </div>
                                    <div class="text-end">
                                        <span class="h5 mb-0"><?= $tech['average'] ?>/5</span>
                                        <div class="text-warning small">
                                            <?= str_repeat('⭐', (int) $tech['average']) ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No satisfaction ratings yet</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

</main>

<?php require_once "../../includes/footer.php"; ?>
