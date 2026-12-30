<?php

require_once "../../config/config.php";
require_once "../../config/database.php";
require_once "../../includes/auth.php";
require_once "../../includes/functions.php";
require_once "../../includes/report_helpers.php";

requireRole('admin');

// Get KPI data
$kpi = getKPISummary($pdo);
$ticketsByMonth = getTicketsByMonth($pdo);
$ticketsByPriority = getTicketsByPriority($pdo);
$ticketsByStatus = getTicketsByStatus($pdo);
$ticketsByCategory = getTicketsByCategory($pdo);
$techPerformance = getTechnicianPerformance($pdo);
$techWorkload = getTechnicianWorkload($pdo);
$overdueTickets = getOverdueTickets($pdo, 5);
$satisfaction = getCustomerSatisfaction($pdo);

require_once "../../includes/header.php";
require_once "../../includes/navbar.php";
require_once "../../includes/sidebar.php";

?>

<main class="main-content">

    <!-- HEADER -->
    <div class="mb-4">
        <h2 class="fw-bold mb-1">Admin Dashboard</h2>
        <p class="text-muted mb-0">System overview and key performance indicators</p>
    </div>

    <!-- KPI CARDS -->
    <div class="row g-3 mb-4">

        <!-- Open Tickets -->
        <div class="col-md-4 col-lg-2">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2">Open Tickets</div>
                    <div class="h3 fw-bold text-primary"><?= $kpi['open'] ?></div>
                </div>
            </div>
        </div>

        <!-- Assigned Tickets -->
        <div class="col-md-4 col-lg-2">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2">Assigned</div>
                    <div class="h3 fw-bold text-info"><?= $kpi['assigned'] ?></div>
                </div>
            </div>
        </div>

        <!-- In Progress -->
        <div class="col-md-4 col-lg-2">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2">In Progress</div>
                    <div class="h3 fw-bold text-warning"><?= $kpi['in_progress'] ?></div>
                </div>
            </div>
        </div>

        <!-- Resolved -->
        <div class="col-md-4 col-lg-2">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2">Resolved</div>
                    <div class="h3 fw-bold text-success"><?= $kpi['resolved'] ?></div>
                </div>
            </div>
        </div>

        <!-- Overdue -->
        <div class="col-md-4 col-lg-2">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2">Overdue</div>
                    <div class="h3 fw-bold text-danger"><?= $kpi['overdue'] ?></div>
                </div>
            </div>
        </div>

        <!-- Avg Resolution -->
        <div class="col-md-4 col-lg-2">
            <div class="card dashboard-card">
                <div class="card-body text-center">
                    <div class="text-muted small mb-2">Avg Resolution</div>
                    <div class="h5 fw-bold"><?= $kpi['avg_resolution_hours'] ?>h <?= $kpi['avg_resolution_minutes'] ?>m</div>
                </div>
            </div>
        </div>

    </div>

    <div class="row g-4">

        <!-- TICKETS BY PRIORITY -->
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Tickets by Priority</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach (['critical' => 'danger', 'high' => 'warning', 'medium' => 'info', 'low' => 'secondary'] as $priority => $color): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="text-capitalize"><?= $priority ?></span>
                                <span class="badge bg-<?= $color ?>"><?= $ticketsByPriority[$priority] ?? 0 ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- TICKETS BY STATUS -->
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Tickets by Status</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($ticketsByStatus as $status => $count): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span class="text-capitalize"><?= str_replace('_', ' ', $status) ?></span>
                                <span class="badge bg-primary"><?= $count ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- TECHNICIAN PERFORMANCE -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Technician Performance</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Technician</th>
                                    <th class="text-center">Assigned</th>
                                    <th class="text-center">Resolved</th>
                                    <th class="text-center">Avg Resolution</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($techPerformance as $tech): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($tech['name']) ?></strong>
                                        </td>
                                        <td class="text-center"><?= $tech['assigned'] ?></td>
                                        <td class="text-center"><span class="badge bg-success"><?= $tech['resolved'] ?></span></td>
                                        <td class="text-center"><?= $tech['avg_hours'] ?>h <?= $tech['avg_minutes'] ?>m</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TECHNICIAN WORKLOAD -->
    <div class="row g-4 mt-2">
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Technician Workload (Active)</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($techWorkload as $tech): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><?= e($tech['name']) ?></span>
                                <span class="badge bg-primary"><?= $tech['active'] ?> active</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- TOP CATEGORIES -->
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Top Categories</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach (array_slice($ticketsByCategory, 0, 8) as $category => $count): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><?= e($category) ?></span>
                                <span class="badge bg-info"><?= $count ?></span>
                            </div>
                        <?php endforeach; ?>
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
                    <h5 class="mb-0">⏰ Overdue Tickets (Oldest First)</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($overdueTickets)): ?>
                        <p class="text-muted">No overdue tickets</p>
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

    <!-- CUSTOMER SATISFACTION -->
    <div class="row g-4 mt-2">
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Customer Satisfaction</h5>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <div class="h2 fw-bold text-success"><?= $satisfaction['average'] ?>/5 ⭐</div>
                        <small class="text-muted"><?= $satisfaction['total_rated'] ?> ratings</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- TECHNICIAN SATISFACTION -->
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">Technician Ratings</h5>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <?php foreach ($satisfaction['by_technician'] as $tech): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= e($tech['name']) ?></strong>
                                    <small class="text-muted d-block"><?= $tech['rated'] ?> ratings</small>
                                </div>
                                <span class="h5 mb-0"><?= $tech['average'] ?> ⭐</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- LINKS TO DETAILED REPORTS -->
    <div class="row g-4 mt-2">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">📊 Detailed Reports</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <a href="<?= BASE_URL ?>admin/reports/tickets.php" class="btn btn-outline-primary w-100">
                                📋 Ticket Analysis
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="<?= BASE_URL ?>admin/reports/technicians.php" class="btn btn-outline-primary w-100">
                                👥 Technician Reports
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="<?= BASE_URL ?>admin/reports/sla.php" class="btn btn-outline-primary w-100">
                                ⏱️ SLA Report
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="<?= BASE_URL ?>admin/reports/exports.php" class="btn btn-outline-primary w-100">
                                📤 Export Data
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</main>

<?php require_once "../../includes/footer.php"; ?>
