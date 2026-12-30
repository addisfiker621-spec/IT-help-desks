<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";
require_once "../includes/satisfaction_helpers.php";

requireRole('admin');

// =========================================================
// USER STATISTICS
// =========================================================

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM users
");

$totalUsers = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'technician'
    AND status = 'active'
");

$totalTechnicians = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM users
    WHERE role = 'employee'
    AND status = 'active'
");

$totalEmployees = (int) $stmt->fetchColumn();

// =========================================================
// TICKET STATISTICS
// =========================================================

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM tickets
");

$totalTickets = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM tickets
    WHERE status = 'open'
");

$openTickets = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM tickets
    WHERE status = 'assigned'
");

$assignedTickets = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM tickets
    WHERE status = 'in_progress'
");

$inProgressTickets = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM tickets
    WHERE status = 'resolved'
");

$resolvedTickets = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM tickets
    WHERE priority = 'critical'
    AND status NOT IN ('resolved', 'closed')
");

$criticalTickets = (int) $stmt->fetchColumn();

$stmt = $pdo->query("
    SELECT COUNT(*)
    FROM tickets
    WHERE auto_assigned = 1
");

$autoAssignedTickets = (int) $stmt->fetchColumn();

// =========================================================
// RECENT TICKETS
// =========================================================

$stmt = $pdo->query("
    SELECT
        t.id,
        t.ticket_number,
        t.subject,
        t.priority,
        t.status,
        t.created_at,

        employee.name AS employee_name,

        technician.name AS technician_name

    FROM tickets t

    INNER JOIN users employee
        ON t.employee_id = employee.id

    LEFT JOIN users technician
        ON t.technician_id = technician.id

    ORDER BY t.created_at DESC

    LIMIT 10
");

$recentTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// RECENT ACTIVITY
// =========================================================

$stmt = $pdo->query("
    SELECT
        a.action,
        a.description,
        a.created_at,
        u.name AS user_name

    FROM activity_logs a

    LEFT JOIN users u
        ON a.user_id = u.id

    ORDER BY a.created_at DESC

    LIMIT 10
");

$recentActivity = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// SATISFACTION STATISTICS
// =========================================================

$satisfactionStats = getSatisfactionStats($pdo, date('Y-m-01'), date('Y-m-t'));

// =========================================================
// PAGE LAYOUT
// =========================================================

require_once "../includes/header.php";

require_once "../includes/navbar.php";

require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <!-- =====================================================
         PAGE HEADER
         ===================================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold mb-1">
                <?= t('Dashboard') ?>
            </h2>

            <p class="text-muted mb-0">

                <?= t('Welcome back') ?>,
                <?= e($_SESSION['user_name']) ?>

            </p>

        </div>

        <div>

            <span class="badge bg-success px-3 py-2">

                ● <?= t('System Online') ?>

            </span>

        </div>

    </div>

    <div class="row g-3 mb-4">

        <div class="col-md-6 col-xl-3">

            <div class="dashboard-kpi dashboard-kpi--navy">

                <div class="kpi-card__icon">
                    <i class="fas fa-ticket-alt"></i>
                </div>

                <div class="kpi-card__body">

                    <span class="kpi-card__label"><?= t('Total Tickets') ?></span>

                    <div class="kpi-card__value">
                        <?= $totalTickets ?>
                    </div>

                    <div class="kpi-card__meta">
                        <?= t('Across all departments') ?>
                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl-3">

            <div class="dashboard-kpi dashboard-kpi--amber">

                <div class="kpi-card__icon">
                    <i class="fas fa-folder-open"></i>
                </div>

                <div class="kpi-card__body">

                    <span class="kpi-card__label"><?= t('Open Tickets') ?></span>

                    <div class="kpi-card__value">
                        <?= $openTickets ?>
                    </div>

                    <div class="kpi-card__meta">
                        <?= t('Awaiting assignment') ?>
                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl-3">

            <div class="dashboard-kpi dashboard-kpi--indigo">

                <div class="kpi-card__icon">
                    <i class="fas fa-hourglass-half"></i>
                </div>

                <div class="kpi-card__body">

                    <span class="kpi-card__label"><?= t('In Progress') ?></span>

                    <div class="kpi-card__value">
                        <?= $inProgressTickets ?>
                    </div>

                    <div class="kpi-card__meta">
                        <?= t('Being worked on now') ?>
                    </div>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl-3">

            <div class="dashboard-kpi dashboard-kpi--green">

                <div class="kpi-card__icon">
                    <i class="fas fa-check-circle"></i>
                </div>

                <div class="kpi-card__body">

                    <span class="kpi-card__label"><?= t('Resolved') ?></span>

                    <div class="kpi-card__value">
                        <?= $resolvedTickets ?>
                    </div>

                    <div class="kpi-card__meta">
                        <?= t('Closed successfully') ?>
                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="row g-4 mb-4">

        <div class="col-lg-8">

            <div class="dashboard-card dashboard-panel">

                <div class="panel-header">
                    <h5><?= t('Ticket Overview') ?></h5>
                </div>

                <div class="overview-grid">

                    <div class="mini-stat">
                        <span class="mini-stat__label"><?= t('Assigned') ?></span>
                        <strong><?= $assignedTickets ?></strong>
                    </div>

                    <div class="mini-stat">
                        <span class="mini-stat__label"><?= t('Awaiting Assignment') ?></span>
                        <strong><?= $openTickets ?></strong>
                    </div>

                    <div class="mini-stat <?= ($criticalTickets > 0) ? 'is-critical' : '' ?>">
                        <span class="mini-stat__label"><?= t('Critical Tickets') ?></span>
                        <strong><?= $criticalTickets ?></strong>
                    </div>

                    <div class="mini-stat">
                        <span class="mini-stat__label"><?= t('Auto Assigned') ?></span>
                        <strong><?= $autoAssignedTickets ?></strong>
                    </div>

                </div>

            </div>

        </div>

        <div class="col-lg-4">

            <div class="dashboard-card dashboard-panel">

                <div class="panel-header">
                    <h5><?= t('Support Team') ?></h5>
                </div>

                <div class="team-list">

                    <div class="team-row">
                        <div class="team-label">
                            <i class="fas fa-users"></i>
                            <span><?= t('Total Users') ?></span>
                        </div>
                        <strong><?= $totalUsers ?></strong>
                    </div>

                    <div class="team-row">
                        <div class="team-label">
                            <i class="fas fa-user-cog"></i>
                            <span><?= t('Technicians') ?></span>
                        </div>
                        <strong><?= $totalTechnicians ?></strong>
                    </div>

                    <div class="team-row">
                        <div class="team-label">
                            <i class="fas fa-user"></i>
                            <span><?= t('Employees') ?></span>
                        </div>
                        <strong><?= $totalEmployees ?></strong>
                    </div>

                </div>

            </div>

        </div>

    </div>

    <div class="dashboard-card satisfaction-panel mb-4">

        <div class="panel-header panel-header--split">

            <h5><?= t('Customer Satisfaction') ?></h5>

            <a href="<?= BASE_URL ?>admin/reports/satisfaction.php" class="btn btn-sm btn-primary"><?= t('View Report') ?></a>

        </div>

        <?php if ($satisfactionStats['total_ratings'] > 0): ?>

            <div class="satisfaction-body">

                <div class="satisfaction-summary">

                    <div class="satisfaction-score">
                        <?= number_format((float) $satisfactionStats['average_rating'], 1) ?>
                    </div>

                    <div class="satisfaction-stars" aria-label="Average rating of <?= number_format((float) $satisfactionStats['average_rating'], 1) ?> out of 5">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="fas fa-star <?= ($i <= round((float) $satisfactionStats['average_rating'])) ? 'filled' : '' ?>"></i>
                        <?php endfor; ?>
                    </div>

                    <div class="satisfaction-note">
                        <?= $satisfactionStats['satisfaction_percentage'] ?>% positive responses
                    </div>

                </div>

                <div class="satisfaction-metrics">

                    <div class="metric-row">
                        <span>Total Responses</span>
                        <strong><?= $satisfactionStats['total_ratings'] ?></strong>
                    </div>

                    <div class="metric-row">
                        <span>Positive</span>
                        <strong><?= $satisfactionStats['satisfaction_percentage'] ?>%</strong>
                    </div>

                    <div class="metric-row">
                        <span>Neutral</span>
                        <strong><?= max(0, 100 - $satisfactionStats['satisfaction_percentage'] - $satisfactionStats['dissatisfaction_percentage']) ?>%</strong>
                    </div>

                    <div class="metric-row">
                        <span>Dissatisfied</span>
                        <strong><?= $satisfactionStats['dissatisfaction_percentage'] ?>%</strong>
                    </div>

                    <div class="satisfaction-progress">
                        <span style="width: <?= $satisfactionStats['satisfaction_percentage'] ?>%;"></span>
                    </div>

                </div>

            </div>

        <?php else: ?>

            <div class="empty-state">
                <i class="fas fa-chart-line"></i>
                <p>No satisfaction ratings yet. Employees can rate tickets once they are resolved.</p>
            </div>

        <?php endif; ?>

    </div>

    <!-- =====================================================
         RECENT TICKETS
         ===================================================== -->

    <div class="card dashboard-card mb-4">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h5 class="fw-bold mb-0">
                    <?= t('Recent Tickets') ?>
                </h5>

                <a
                    href="<?= BASE_URL ?>admin/tickets.php"
                    class="btn btn-sm btn-outline-primary"
                >
                    <?= t('View All') ?>
                </a>

            </div>

            <?php if (empty($recentTickets)): ?>

                <div class="text-center py-5 text-muted">

                    <div class="fs-1 mb-3">
                        🎫
                    </div>

                    <p class="mb-0">
                        <?= t('No tickets have been created yet.') ?>
                    </p>

                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table align-middle">

                        <thead>

                            <tr>

                                <th>
                                    Ticket
                                </th>

                                <th>
                                    Subject
                                </th>

                                <th>
                                    Employee
                                </th>

                                <th>
                                    Technician
                                </th>

                                <th>
                                    Priority
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Created
                                </th>

                            </tr>

                        </thead>

                        <tbody>

                        <?php foreach ($recentTickets as $ticket): ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= e($ticket['ticket_number']) ?>
                                    </strong>

                                </td>

                                <td>

                                    <?= e($ticket['subject']) ?>

                                </td>

                                <td>

                                    <?= e($ticket['employee_name']) ?>

                                </td>

                                <td>

                                    <?php if ($ticket['technician_name']): ?>

                                        <?= e($ticket['technician_name']) ?>

                                    <?php else: ?>

                                        <span class="text-muted">
                                            Unassigned
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?php

                                    $priorityClass = match ($ticket['priority']) {

                                        'critical' => 'danger',

                                        'high' => 'warning',

                                        'medium' => 'primary',

                                        'low' => 'secondary',

                                        default => 'secondary'

                                    };

                                    ?>

                                    <span
                                        class="badge bg-<?= $priorityClass ?>"
                                    >

                                        <?= e(ucfirst($ticket['priority'])) ?>

                                    </span>

                                </td>

                                <td>

                                    <?php

                                    $statusClass = match ($ticket['status']) {

                                        'open' => 'warning',

                                        'assigned' => 'info',

                                        'in_progress' => 'primary',

                                        'waiting_user' => 'secondary',

                                        'resolved' => 'success',

                                        'closed' => 'dark',

                                        default => 'secondary'

                                    };

                                    ?>

                                    <span
                                        class="badge bg-<?= $statusClass ?>"
                                    >

                                        <?= e(
                                            ucwords(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $ticket['status']
                                                )
                                            )
                                        ) ?>

                                    </span>

                                </td>

                                <td>

                                    <small class="text-muted">

                                        <?= e($ticket['created_at']) ?>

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

    <!-- =====================================================
         RECENT ACTIVITY
         ===================================================== -->

    <div class="card dashboard-card mb-4">

        <div class="card-body p-0">

            <div class="d-flex justify-content-between align-items-center px-3 pt-3 pb-2 border-bottom">

                <h5 class="fw-bold mb-0">
                    Recent Activity
                </h5>

                <button
                    class="btn btn-link btn-sm text-decoration-none p-0"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#recent-activity-panel"
                    aria-expanded="false"
                    aria-controls="recent-activity-panel"
                >
                    View
                </button>

            </div>

            <div id="recent-activity-panel" class="collapse">

                <div class="p-3">

                    <?php if (empty($recentActivity)): ?>

                        <div class="text-center py-5 text-muted">

                            <div class="fs-1 mb-3">
                                📋
                            </div>

                            <p class="mb-0">
                                No activity recorded yet.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="list-group list-group-flush">

                            <?php foreach ($recentActivity as $activity): ?>

                                <div class="list-group-item px-0">

                                    <div class="d-flex justify-content-between">

                                        <div>

                                            <strong>

                                                <?= e(
                                                    $activity['user_name']
                                                    ?? 'System'
                                                ) ?>

                                            </strong>

                                            <div>

                                                <?= e($activity['action']) ?>

                                            </div>

                                            <?php if ($activity['description']): ?>

                                                <small class="text-muted">

                                                    <?= e(
                                                        $activity['description']
                                                    ) ?>

                                                </small>

                                            <?php endif; ?>

                                        </div>

                                        <small class="text-muted">

                                            <?= e(
                                                $activity['created_at']
                                            ) ?>

                                        </small>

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

<?php

require_once "../includes/footer.php";

?>
