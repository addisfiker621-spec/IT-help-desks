<?php

require_once __DIR__ . "/../../config/config.php";
require_once __DIR__ . "/../../config/database.php";
require_once __DIR__ . "/../../includes/auth.php";
require_once __DIR__ . "/../../includes/functions.php";
require_once __DIR__ . "/../../includes/satisfaction_helpers.php";

requireRole('admin');

// Get date range from request
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// Validate dates
if (!DateTime::createFromFormat('Y-m-d', $startDate) || !DateTime::createFromFormat('Y-m-d', $endDate)) {
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-t');
}

$stats = getSatisfactionStats($pdo, $startDate . ' 00:00:00', $endDate . ' 23:59:59');
$byTechnician = getSatisfactionByTechnician($pdo, $startDate . ' 00:00:00', $endDate . ' 23:59:59');
$trend = getSatisfactionTrend($pdo, 30);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Satisfaction Report - <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    
    <?php require_once __DIR__ . "/../../includes/navbar.php"; ?>
    <?php require_once __DIR__ . "/../../includes/sidebar.php"; ?>

    <div class="main-content">
        
        <div class="container-fluid">
            
            <div class="row mb-4">
                <div class="col-12">
                    <h2 class="mb-4">📊 Customer Satisfaction Report</h2>
                </div>
            </div>

            <!-- Date Filter -->
            <div class="card dashboard-card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Start Date</label>
                            <input type="date" class="form-control" name="start_date" value="<?= $startDate ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">End Date</label>
                            <input type="date" class="form-control" name="end_date" value="<?= $endDate ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">Filter</button>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <a href="satisfaction.php" class="btn btn-outline-secondary w-100">Reset</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Overall Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="satisfaction-stat">
                        <div class="stat-value"><?= $stats['average_rating'] ?>/5</div>
                        <div class="stat-label">Average Rating</div>
                        <div style="margin-top: 8px;">
                            <?= displayRatingStars((int)$stats['average_rating']) ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="satisfaction-stat">
                        <div class="stat-value"><?= $stats['total_ratings'] ?></div>
                        <div class="stat-label">Total Ratings</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="satisfaction-stat">
                        <div class="stat-value"><?= $stats['satisfaction_percentage'] ?>%</div>
                        <div class="stat-label">Satisfied (4-5 ⭐)</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="satisfaction-stat">
                        <div class="stat-value"><?= $stats['dissatisfaction_percentage'] ?>%</div>
                        <div class="stat-label">Dissatisfied (1-2 ⭐)</div>
                    </div>
                </div>
            </div>

            <!-- Rating Distribution -->
            <div class="card dashboard-card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Rating Distribution</h5>
                </div>
                <div class="card-body">
                    <div class="rating-progress">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                        <div class="rating-progress-item">
                            <div class="rating-progress-label">
                                <span><?= $i ?> ⭐ <?= str_repeat('★', $i) ?></span>
                                <span><?= $stats['by_rating'][$i] ?> ratings</span>
                            </div>
                            <div class="rating-progress-bar">
                                <?php 
                                    $percentage = $stats['total_ratings'] > 0 ? 
                                        ($stats['by_rating'][$i] / $stats['total_ratings']) * 100 : 0;
                                ?>
                                <div class="rating-progress-fill" style="width: <?= $percentage ?>%">
                                    <?= $percentage > 5 ? round($percentage, 1) . '%' : '' ?>
                                </div>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>

            <!-- Technician Performance -->
            <div class="card dashboard-card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0">Technician Performance</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($byTechnician)): ?>
                    <div class="alert alert-info">
                        No satisfaction data available for this period.
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover satisfaction-table">
                            <thead>
                                <tr>
                                    <th>Technician</th>
                                    <th>Avg Rating</th>
                                    <th>Total Ratings</th>
                                    <th>Satisfied</th>
                                    <th>Dissatisfied</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($byTechnician as $tech): ?>
                                <tr>
                                    <td><?= e($tech['name'] ?? 'Unknown') ?></td>
                                    <td>
                                        <strong><?= round($tech['average_rating'] ?? 0, 2) ?>/5</strong>
                                        <?php if ($tech['average_rating']): ?>
                                            <?php if ($tech['average_rating'] >= 4): ?>
                                                <span class="rating-badge excellent">Excellent</span>
                                            <?php elseif ($tech['average_rating'] >= 3): ?>
                                                <span class="rating-badge good">Good</span>
                                            <?php elseif ($tech['average_rating'] >= 2): ?>
                                                <span class="rating-badge average">Average</span>
                                            <?php else: ?>
                                                <span class="rating-badge poor">Poor</span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $tech['total_ratings'] ?? 0 ?></td>
                                    <td>
                                        <span class="badge bg-success"><?= $tech['satisfied_count'] ?? 0 ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-danger"><?= $tech['dissatisfied_count'] ?? 0 ?></span>
                                    </td>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
