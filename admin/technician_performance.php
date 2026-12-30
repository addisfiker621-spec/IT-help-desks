<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('admin');

// =========================================================
// GET ALL TECHNICIANS PERFORMANCE DATA
// =========================================================

$stmt = $pdo->query("
    SELECT 
        u.id,
        u.name,
        u.email,
        COUNT(CASE WHEN t.status IN ('resolved', 'closed') THEN 1 END) as resolved_count,
        COUNT(t.id) as total_tickets,
        COUNT(CASE WHEN t.status IN ('assigned', 'in_progress', 'waiting_user', 'reopened') THEN 1 END) as active_count,
        AVG(CASE WHEN sr.rating > 0 THEN sr.rating ELSE NULL END) as avg_rating,
        COUNT(CASE WHEN sr.rating > 0 THEN 1 END) as total_ratings,
        AVG(CASE WHEN t.status IN ('resolved', 'closed') AND t.resolved_at IS NOT NULL 
                THEN HOUR(TIMEDIFF(t.resolved_at, t.created_at))
                ELSE NULL END) as avg_resolution_hours
    FROM users u
    LEFT JOIN tickets t ON u.id = t.technician_id
    LEFT JOIN satisfaction_ratings sr ON t.id = sr.ticket_id
    WHERE u.role = 'technician'
    AND u.status = 'active'
    GROUP BY u.id
    ORDER BY u.name ASC
");

$technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// GET SATISFACTION BREAKDOWN BY TECHNICIAN
// =========================================================

$satisfactionBreakdown = [];
foreach ($technicians as $tech) {
    $stmt = $pdo->prepare("
        SELECT 
            sr.rating,
            COUNT(sr.id) as count
        FROM satisfaction_ratings sr
        INNER JOIN tickets t ON sr.ticket_id = t.id
        WHERE t.technician_id = ?
        GROUP BY sr.rating
        ORDER BY sr.rating DESC
    ");
    $stmt->execute([$tech['id']]);
    $satisfactionBreakdown[$tech['id']] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

require_once "../includes/header.php";
require_once "../includes/navbar.php";
require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <?php displayFlashMessage(); ?>

    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="mb-4">
        <h2 class="fw-bold mb-1">
            👥 Technician Performance Dashboard
        </h2>
        <p class="text-muted mb-0">
            Monitor technician progress, customer satisfaction, and performance metrics.
        </p>
    </div>

    <!-- =====================================================
         TECHNICIANS PERFORMANCE TABLE
         ===================================================== -->

    <div class="card dashboard-card">
        <div class="card-body">
            <h5 class="fw-bold mb-4">Team Performance Overview</h5>

            <?php if (empty($technicians)): ?>
                <p class="text-muted text-center py-4">
                    No active technicians found.
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Technician</th>
                                <th class="text-center">Total Tickets</th>
                                <th class="text-center">Resolved</th>
                                <th class="text-center">Active</th>
                                <th class="text-center">Avg Rating</th>
                                <th class="text-center">Avg Resolution Time</th>
                                <th class="text-center">Feedback Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($technicians as $tech): ?>
                                <tr onclick="location.href='<?= BASE_URL ?>admin/technician_detail.php?id=<?= $tech['id'] ?>'" style="cursor: pointer;">
                                    <td>
                                        <strong><?= e($tech['name']) ?></strong>
                                        <br>
                                        <small class="text-muted"><?= e($tech['email']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-secondary"><?= (int) $tech['total_tickets'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success"><?= (int) $tech['resolved_count'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-warning text-dark"><?= (int) $tech['active_count'] ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($tech['total_ratings'] > 0): ?>
                                            <div>
                                                <strong><?= number_format((float) $tech['avg_rating'], 1) ?></strong>
                                                <span>⭐</span>
                                            </div>
                                            <small class="text-muted"><?= (int) $tech['total_ratings'] ?> ratings</small>
                                        <?php else: ?>
                                            <small class="text-muted">N/A</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($tech['avg_resolution_hours']): ?>
                                            <strong><?= round((float) $tech['avg_resolution_hours']) ?> hrs</strong>
                                        <?php else: ?>
                                            <small class="text-muted">N/A</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info"><?= (int) $tech['total_ratings'] ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- =====================================================
         SATISFACTION STATISTICS
         ===================================================== -->

    <div class="row g-3 mt-4">
        <?php
        $overallStats = [
            'total_technicians' => 0,
            'total_resolved' => 0,
            'total_active' => 0,
            'avg_rating' => 0,
            'total_ratings' => 0
        ];

        foreach ($technicians as $tech) {
            $overallStats['total_technicians']++;
            $overallStats['total_resolved'] += (int) $tech['resolved_count'];
            $overallStats['total_active'] += (int) $tech['active_count'];
            $overallStats['total_ratings'] += (int) $tech['total_ratings'];
        }

        if ($overallStats['total_ratings'] > 0) {
            $ratingSum = 0;
            foreach ($technicians as $tech) {
                if ($tech['total_ratings'] > 0) {
                    $ratingSum += (float) $tech['avg_rating'] * $tech['total_ratings'];
                }
            }
            $overallStats['avg_rating'] = $ratingSum / $overallStats['total_ratings'];
        }
        ?>

        <div class="col-md-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <small class="text-muted">Active Technicians</small>
                    <h3 class="fw-bold mt-2 mb-0"><?= $overallStats['total_technicians'] ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <small class="text-muted">Total Resolved Tickets</small>
                    <h3 class="fw-bold mt-2 mb-0"><?= $overallStats['total_resolved'] ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <small class="text-muted">Currently Active</small>
                    <h3 class="fw-bold mt-2 mb-0"><?= $overallStats['total_active'] ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <small class="text-muted">Team Avg. Rating</small>
                    <h3 class="fw-bold mt-2 mb-0">
                        <?= $overallStats['total_ratings'] > 0 ? number_format($overallStats['avg_rating'], 1) : 'N/A' ?>
                        <span style="font-size: 18px;">⭐</span>
                    </h3>
                </div>
            </div>
        </div>

    </div>

</main>

<?php require_once "../includes/footer.php"; ?>
