<?php

require_once "../../config/config.php";
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/functions.php";
require_once "../../includes/report_helpers.php";

requireRole('admin');

// Calculate SLA metrics (basic implementation)
$stmt = $pdo->query("
    SELECT
        COUNT(*) as total_resolved,
        COUNT(CASE WHEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) <= 24 THEN 1 END) as met_sla,
        AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours
    FROM tickets
    WHERE status IN ('resolved', 'closed')
    AND resolved_at IS NOT NULL
");

$slaData = $stmt->fetch(PDO::FETCH_ASSOC);
$slaPercentage = $slaData['total_resolved'] > 0 ? round(($slaData['met_sla'] / $slaData['total_resolved']) * 100, 1) : 0;

// Get overdue tickets
$overdueTickets = getOverdueTickets($pdo, 20);

require_once "../../includes/header.php";
require_once "../../includes/navbar.php";
require_once "../../includes/sidebar.php";

?>

<main class="main-content">

    <div class="mb-4">
        <h2 class="fw-bold mb-1">SLA Report</h2>
        <p class="text-muted mb-0">Service Level Agreement compliance metrics</p>
    </div>

    <div class="row g-4">

        <!-- SLA COMPLIANCE OVERVIEW -->
        <div class="col-md-4">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2">SLA Compliance Rate</div>
                    <div class="h2 fw-bold text-<?= $slaPercentage >= 80 ? 'success' : 'warning' ?>">
                        <?= $slaPercentage ?>%
                    </div>
                    <small class="text-muted"><?= $slaData['met_sla'] ?> of <?= $slaData['total_resolved'] ?> resolved</small>
                </div>
            </div>
        </div>

        <!-- TOTAL RESOLVED -->
        <div class="col-md-4">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2">Total Resolved Tickets</div>
                    <div class="h2 fw-bold text-primary"><?= $slaData['total_resolved'] ?></div>
                </div>
            </div>
        </div>

        <!-- AVERAGE RESOLUTION -->
        <div class="col-md-4">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2">Average Resolution Time</div>
                    <div class="h3 fw-bold">
                        <?php
                        $hours = (int) $slaData['avg_hours'];
                        $minutes = (int) (($slaData['avg_hours'] - $hours) * 60);
                        ?>
                        <?= $hours ?>h <?= $minutes ?>m
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- OVERDUE TICKETS -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">⏰ Tickets Exceeding SLA (24h threshold)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($overdueTickets)): ?>
                        <p class="text-muted text-center py-4">All tickets are within SLA! ✅</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Ticket</th>
                                        <th>Employee</th>
                                        <th>Assigned To</th>
                                        <th>Created</th>
                                        <th class="text-center">Hours Overdue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($overdueTickets as $ticket): ?>
                                        <tr class="table-danger">
                                            <td>
                                                <a href="<?= BASE_URL ?>admin/ticket_view.php?id=<?= $ticket['id'] ?>">
                                                    <?= e($ticket['ticket_number']) ?>
                                                </a>
                                            </td>
                                            <td><?= e($ticket['employee']) ?></td>
                                            <td><?= e($ticket['technician']) ?></td>
                                            <td><?= date('M d, H:i', strtotime($ticket['created'])) ?></td>
                                            <td class="text-center"><strong><?= $ticket['hours_overdue'] ?>h</strong></td>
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

    <!-- NOTES -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="alert alert-info">
                <strong>ℹ️ SLA Configuration:</strong>
                <p class="mb-0">Current SLA threshold: <strong>24 hours</strong> to resolve tickets. This can be configured in settings.</p>
            </div>
        </div>
    </div>

</main>

<?php require_once "../../includes/footer.php"; ?>
