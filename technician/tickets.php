<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('technician');

$technicianId = (int) getUserId();

$status = $_GET['status'] ?? 'all';

$allowedStatuses = [
    'all',
    'assigned',
    'in_progress',
    'waiting_user',
    'reopened',
    'resolved',
    'closed'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}

$sql = "
    SELECT

        t.id,
        t.ticket_number,
        t.subject,
        t.priority,
        t.status,
        t.created_at,

        employee.name AS employee_name,

        c.name AS category_name

    FROM tickets t

    INNER JOIN users employee
        ON t.employee_id = employee.id

    LEFT JOIN categories c
        ON t.category_id = c.id

    WHERE t.technician_id = ?

";

$params = [$technicianId];

if ($status !== 'all') {

    $sql .= "
        AND t.status = ?
    ";

    $params[] = $status;

}

$sql .= "
    ORDER BY

        CASE t.priority

            WHEN 'critical' THEN 1
            WHEN 'high' THEN 2
            WHEN 'medium' THEN 3
            WHEN 'low' THEN 4

            ELSE 5

        END,

        t.created_at DESC
";

$stmt = $pdo->prepare($sql);

$stmt->execute($params);

$tickets =
    $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../includes/header.php";

require_once "../includes/navbar.php";

require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <?php displayFlashMessage(); ?>

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold mb-1">
                My Tickets
            </h2>

            <p class="text-muted mb-0">
                Tickets assigned to you.
            </p>

        </div>

        <a
            href="<?= BASE_URL ?>technician/dashboard.php"
            class="btn btn-outline-secondary"
        >

            Dashboard

        </a>

    </div>

    <!-- =====================================================
         FILTER
         ===================================================== -->

    <div class="mb-4">

        <div class="btn-group">

            <?php foreach ($allowedStatuses as $item): ?>

                <a
                    href="<?= BASE_URL ?>technician/tickets.php?status=<?= e($item) ?>"
                    class="btn <?= $status === $item
                        ? 'btn-primary'
                        : 'btn-outline-primary' ?>"
                >

                    <?= e(
                        $item === 'all'
                            ? 'All'
                            : ucwords(
                                str_replace(
                                    '_',
                                    ' ',
                                    $item
                                )
                            )
                    ) ?>

                </a>

            <?php endforeach; ?>

        </div>

    </div>

    <!-- =====================================================
         TABLE
         ===================================================== -->

    <div class="card dashboard-card">

        <div class="card-body">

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
                            <th>Created</th>
                            <th></th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($tickets)): ?>

                        <tr>

                            <td
                                colspan="8"
                                class="text-center py-5"
                            >

                                <span class="text-muted">

                                    No tickets found.

                                </span>

                            </td>

                        </tr>

                    <?php endif; ?>

                    <?php foreach ($tickets as $ticket): ?>

                        <tr>

                            <td>

                                <?= e(
                                    $ticket['ticket_number']
                                ) ?>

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

                                <span class="badge bg-secondary">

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

                                    <?= e(
                                        $ticket['created_at']
                                    ) ?>

                                </small>

                            </td>

                            <td>

                                <a
                                    href="<?= BASE_URL ?>technician/ticket_view.php?id=<?= (int) $ticket['id'] ?>"
                                    class="btn btn-sm btn-outline-primary"
                                >

                                    View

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
