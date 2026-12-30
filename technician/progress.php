<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('technician');

$technicianId = (int) getUserId();

// =========================================================
// PERFORMANCE METRICS
// =========================================================

// Total resolved tickets
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM tickets
    WHERE technician_id = ?
    AND status IN ('resolved', 'closed')
");
$stmt->execute([$technicianId]);
$resolvedCount = (int) $stmt->fetchColumn();

// Total tickets handled
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM tickets
    WHERE technician_id = ?
");
$stmt->execute([$technicianId]);
$totalCount = (int) $stmt->fetchColumn();

// Active tickets
$stmt = $pdo->prepare("
    SELECT COUNT(*) as total
    FROM tickets
    WHERE technician_id = ?
    AND status IN ('assigned', 'in_progress', 'waiting_user', 'reopened')
");
$stmt->execute([$technicianId]);
$activeCount = (int) $stmt->fetchColumn();

// Average satisfaction rating
$stmt = $pdo->prepare("
    SELECT 
        AVG(sr.rating) as avg_rating,
        COUNT(sr.id) as total_ratings
    FROM satisfaction_ratings sr
    INNER JOIN tickets t ON sr.ticket_id = t.id
    WHERE t.technician_id = ?
");
$stmt->execute([$technicianId]);
$satisfactionData = $stmt->fetch(PDO::FETCH_ASSOC);
$avgRating = (float) ($satisfactionData['avg_rating'] ?? 0);
$totalRatings = (int) ($satisfactionData['total_ratings'] ?? 0);

// Average resolution time (in hours)
$stmt = $pdo->prepare("
    SELECT 
        AVG(HOUR(TIMEDIFF(COALESCE(resolved_at, NOW()), created_at))) as avg_hours
    FROM tickets
    WHERE technician_id = ?
    AND status IN ('resolved', 'closed')
    AND resolved_at IS NOT NULL
");
$stmt->execute([$technicianId]);
$resolutionData = $stmt->fetch(PDO::FETCH_ASSOC);
$avgResolutionHours = (int) ($resolutionData['avg_hours'] ?? 0);

// =========================================================
// SATISFACTION BREAKDOWN
// =========================================================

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
$stmt->execute([$technicianId]);
$ratingBreakdown = $stmt->fetchAll(PDO::FETCH_ASSOC);
$ratingCounts = ['5' => 0, '4' => 0, '3' => 0, '2' => 0, '1' => 0];
foreach ($ratingBreakdown as $row) {
    $ratingCounts[$row['rating']] = (int) $row['count'];
}

// =========================================================
// RESOLVED TICKETS WITH FEEDBACK
// =========================================================

$stmt = $pdo->prepare("
    SELECT 
        t.id,
        t.ticket_number,
        t.subject,
        t.priority,
        t.status,
        t.created_at,
        t.resolved_at,
        t.category_id,
        employee.name AS employee_name,
        employee.email AS employee_email,
        c.name AS category_name,
        sr.rating,
        sr.feedback,
        sr.created_at as rating_date
    FROM tickets t
    INNER JOIN users employee ON t.employee_id = employee.id
    LEFT JOIN categories c ON t.category_id = c.id
    LEFT JOIN satisfaction_ratings sr ON t.id = sr.ticket_id
    WHERE t.technician_id = ?
    AND t.status IN ('resolved', 'closed')
    ORDER BY t.resolved_at DESC
    LIMIT 50
");
$stmt->execute([$technicianId]);
$resolvedTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
            📊 Progress & Performance
        </h2>
        <p class="text-muted mb-0">
            View your resolved tickets, customer feedback, and performance metrics.
        </p>
    </div>

    <!-- =====================================================
         KEY METRICS
         ===================================================== -->

    <div class="row g-3 mb-4">

        <!-- Resolved Tickets -->
        <div class="col-md-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <small class="text-muted">Tickets Resolved</small>
                            <h3 class="fw-bold mt-2 mb-0"><?= $resolvedCount ?></h3>
                            <small class="text-muted">out of <?= $totalCount ?> total</small>
                        </div>
                        <span style="font-size: 24px;">✅</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Tickets -->
        <div class="col-md-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <small class="text-muted">Active Tickets</small>
                            <h3 class="fw-bold mt-2 mb-0"><?= $activeCount ?></h3>
                            <small class="text-muted">In progress or assigned</small>
                        </div>
                        <span style="font-size: 24px;">⏳</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Average Rating -->
        <div class="col-md-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <small class="text-muted">Avg. Rating</small>
                            <h3 class="fw-bold mt-2 mb-0">
                                <?= $totalRatings > 0 ? number_format($avgRating, 1) : 'N/A' ?>
                                <span style="font-size: 18px;">⭐</span>
                            </h3>
                            <small class="text-muted"><?= $totalRatings ?> ratings received</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Avg Resolution Time -->
        <div class="col-md-6 col-xl-3">
            <div class="card dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <small class="text-muted">Avg. Resolution Time</small>
                            <h3 class="fw-bold mt-2 mb-0"><?= $avgResolutionHours ?> hrs</h3>
                            <small class="text-muted">Average time to resolve</small>
                        </div>
                        <span style="font-size: 24px;">⏱️</span>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- =====================================================
         SATISFACTION BREAKDOWN
         ===================================================== -->

    <?php if ($totalRatings > 0): ?>
        <div class="card dashboard-card mb-4">
            <div class="card-body">
                <h5 class="fw-bold mb-4">Customer Satisfaction Breakdown</h5>

                <div class="row g-3">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <div class="col-md-6">
                            <div class="d-flex align-items-center gap-3">
                                <div style="min-width: 60px;">
                                    <span style="font-size: 20px;">
                                        <?= str_repeat('⭐', $i) . str_repeat('☆', 5 - $i) ?>
                                    </span>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="progress" style="height: 24px;">
                                        <?php
                                        $percentage = $totalRatings > 0 ? ($ratingCounts[$i] / $totalRatings) * 100 : 0;
                                        $barColor = $i >= 4 ? '#28a745' : ($i === 3 ? '#ffc107' : '#dc3545');
                                        ?>
                                        <div
                                            class="progress-bar"
                                            role="progressbar"
                                            style="width: <?= $percentage ?>%; background-color: <?= $barColor ?>;"
                                            aria-valuenow="<?= $percentage ?>"
                                            aria-valuemin="0"
                                            aria-valuemax="100"
                                        >
                                            <small style="color: white; font-weight: bold;">
                                                <?= $ratingCounts[$i] ?>
                                                (<?= number_format($percentage, 1) ?>%)
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- =====================================================
         RESOLVED TICKETS WITH FEEDBACK
         ===================================================== -->

    <div class="card dashboard-card">
        <div class="card-body">
            <h5 class="fw-bold mb-4">
                Resolved Tickets & Customer Feedback
                <span class="badge bg-secondary"><?= count($resolvedTickets) ?></span>
            </h5>

            <?php if (empty($resolvedTickets)): ?>
                <p class="text-muted text-center py-4">
                    No resolved tickets yet. Keep working to build your performance record!
                </p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Ticket</th>
                                <th>Category</th>
                                <th>Priority</th>
                                <th>Employee</th>
                                <th>Feedback</th>
                                <th>Rating</th>
                                <th>Resolved</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($resolvedTickets as $ticket): ?>
                                <tr>
                                    <td>
                                        <a href="<?= BASE_URL ?>technician/ticket_view.php?id=<?= $ticket['id'] ?>" class="text-decoration-none fw-semibold">
                                            <?= e($ticket['ticket_number']) ?>
                                        </a>
                                        <br>
                                        <small class="text-muted"><?= e(substr($ticket['subject'], 0, 40)) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark">
                                            <?= e($ticket['category_name'] ?? 'N/A') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $ticket['priority'] === 'critical' ? 'danger' : 
                                            ($ticket['priority'] === 'high' ? 'warning' : 
                                            ($ticket['priority'] === 'medium' ? 'info' : 'success'))
                                        ?>">
                                            <?= ucfirst($ticket['priority']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <small>
                                            <strong><?= e($ticket['employee_name']) ?></strong><br>
                                            <span class="text-muted"><?= e($ticket['employee_email']) ?></span>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ($ticket['rating']): ?>
                                            <div>
                                                <small><?= e(substr($ticket['feedback'] ?? 'No comment', 0, 35)) ?></small>
                                                <?php if ($ticket['feedback'] && strlen($ticket['feedback']) > 35): ?>
                                                    <small class="text-muted">...</small>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <small class="text-muted italic">No feedback yet</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($ticket['rating']): ?>
                                            <div title="<?= $ticket['rating'] ?>/5 stars">
                                                <?= str_repeat('⭐', $ticket['rating']) . str_repeat('☆', 5 - $ticket['rating']) ?>
                                            </div>
                                        <?php else: ?>
                                            <small class="text-muted">Pending</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <?= date('M d, Y', strtotime($ticket['resolved_at'])) ?>
                                        </small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</main>

<?php require_once "../includes/footer.php"; ?>
