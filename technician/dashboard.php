<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('technician');

$technicianId = (int) getUserId();

// =========================================================
// TICKET COUNTS
// =========================================================

$stmt = $pdo->prepare("
    SELECT
        status,
        COUNT(*) AS total

    FROM tickets

    WHERE technician_id = ?

    GROUP BY status
");

$stmt->execute([$technicianId]);

$counts = [];

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

    $counts[$row['status']] = (int) $row['total'];

}

$totalAssigned =
    array_sum($counts);

// =========================================================
// ACTIVE TICKETS
// =========================================================

$stmt = $pdo->prepare("
    SELECT

        t.id,
        t.ticket_number,
        t.subject,
        t.priority,
        t.status,
        t.created_at,
        t.assigned_at,

        employee.name AS employee_name,

        c.name AS category_name

    FROM tickets t

    INNER JOIN users employee
        ON t.employee_id = employee.id

    LEFT JOIN categories c
        ON t.category_id = c.id

    WHERE t.technician_id = ?

    AND t.status IN (
        'assigned',
        'in_progress',
        'waiting_user'
    )

    ORDER BY

        CASE t.priority

            WHEN 'critical' THEN 1
            WHEN 'high' THEN 2
            WHEN 'medium' THEN 3
            WHEN 'low' THEN 4
            ELSE 5

        END,

        t.created_at ASC

    LIMIT 20
");

$stmt->execute([$technicianId]);

$activeTickets =
    $stmt->fetchAll(PDO::FETCH_ASSOC);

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
            Technician Dashboard
        </h2>

        <p class="text-muted mb-0">
            Manage your assigned IT support tickets.
        </p>

    </div>

    <!-- =====================================================
         STATISTICS
         ===================================================== -->

    <div class="row g-3 mb-4">

        <div class="col-md-6 col-xl-3">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Total Assigned
                    </small>

                    <h3 class="fw-bold mt-2 mb-0">

                        <?= $totalAssigned ?>

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl-3">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <small class="text-muted">
                        New Assigned
                    </small>

                    <h3 class="fw-bold mt-2 mb-0">

                        <?= $counts['assigned'] ?? 0 ?>

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl-3">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <small class="text-muted">
                        In Progress
                    </small>

                    <h3 class="fw-bold mt-2 mb-0">

                        <?= $counts['in_progress'] ?? 0 ?>

                    </h3>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl-3">

            <div class="card dashboard-card h-100">

                <div class="card-body">

                    <small class="text-muted">
                        Resolved
                    </small>

                    <h3 class="fw-bold mt-2 mb-0">

                        <?= $counts['resolved'] ?? 0 ?>

                    </h3>

                </div>

            </div>

        </div>

    </div>

    <!-- =====================================================
         ACTIVE TICKETS
         ===================================================== -->

    <div class="card dashboard-card">

        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-4">

                <div>

                    <h5 class="fw-bold mb-1">
                        My Active Tickets
                    </h5>

                    <small class="text-muted">
                        Tickets currently assigned to you
                    </small>

                </div>

                <a
                    href="<?= BASE_URL ?>technician/tickets.php"
                    class="btn btn-outline-primary btn-sm"
                >

                    View All

                </a>

            </div>

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>

                        <tr>

                            <th>Ticket</th>
                            <th>Employee</th>
                            <th>Subject</th>
                            <th>Category</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Action</th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($activeTickets)): ?>

                        <tr>

                            <td
                                colspan="7"
                                class="text-center py-5"
                            >

                                <div class="text-muted">

                                    No active tickets.

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                    <?php foreach ($activeTickets as $ticket): ?>

                        <tr>

                            <td>

                                <span class="fw-semibold">

                                    <?= e(
                                        $ticket['ticket_number']
                                    ) ?>

                                </span>

                            </td>

                            <td>

                                <?= e(
                                    $ticket['employee_name']
                                ) ?>

                            </td>

                            <td>

                                <?= e(
                                    $ticket['subject']
                                ) ?>

                            </td>

                            <td>

                                <?= e(
                                    $ticket['category_name']
                                    ?? 'N/A'
                                ) ?>

                            </td>

                            <td>

                                <?php

                                $priorityClass = match (
                                    $ticket['priority']
                                ) {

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

                                    <?= e(
                                        ucfirst(
                                            $ticket['priority']
                                        )
                                    ) ?>

                                </span>

                            </td>

                            <td>

                                <?php

                                $statusClass = match (
                                    $ticket['status']
                                ) {

                                    'assigned' => 'info',

                                    'in_progress' => 'primary',

                                    'waiting_user' => 'secondary',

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

                                <a
                                    href="<?= BASE_URL ?>technician/ticket_view.php?id=<?= (int) $ticket['id'] ?>"
                                    class="btn btn-sm btn-primary"
                                >

                                    Open

                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</main>

<?php require_once "../includes/footer.php"; ?>
