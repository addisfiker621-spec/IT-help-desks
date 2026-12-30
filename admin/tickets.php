<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('admin');

// =========================================================
// FILTER
// =========================================================

$status = $_GET['status'] ?? 'all';

$allowedStatuses = [
    'all',
    'open',
    'assigned',
    'in_progress',
    'waiting_user',
    'resolved',
    'closed'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = 'all';
}

// =========================================================
// SEARCH
// =========================================================

$search = trim($_GET['search'] ?? '');

// =========================================================
// BUILD QUERY
// =========================================================

$sql = "
    SELECT

        t.id,
        t.ticket_number,
        t.subject,
        t.priority,
        t.status,
        t.created_at,

        employee.name AS employee_name,

        technician.name AS technician_name,

        c.name AS category_name

    FROM tickets t

    INNER JOIN users employee
        ON t.employee_id = employee.id

    LEFT JOIN users technician
        ON t.technician_id = technician.id

    LEFT JOIN categories c
        ON t.category_id = c.id

    WHERE 1 = 1
";

$params = [];

// =========================================================
// STATUS FILTER
// =========================================================

if ($status !== 'all') {

    $sql .= "
        AND t.status = ?
    ";

    $params[] = $status;
}

// =========================================================
// SEARCH
// =========================================================

if ($search !== '') {

    $sql .= "
        AND (
            t.ticket_number LIKE ?
            OR t.subject LIKE ?
            OR employee.name LIKE ?
        )
    ";

    $searchValue = '%' . $search . '%';

    $params[] = $searchValue;
    $params[] = $searchValue;
    $params[] = $searchValue;
}

// =========================================================
// ORDER
// =========================================================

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

$tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// COUNTS
// =========================================================

$countStmt = $pdo->query("
    SELECT
        status,
        COUNT(*) AS total

    FROM tickets

    GROUP BY status
");

$statusCounts = [];

foreach ($countStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {

    $statusCounts[$row['status']] = (int) $row['total'];

}

$totalTickets = array_sum($statusCounts);

require_once "../includes/header.php";

require_once "../includes/navbar.php";

require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold mb-1">
                Ticket Management
            </h2>

            <p class="text-muted mb-0">
                Review, manage and assign IT support tickets.
            </p>

        </div>

    </div>

    <?php displayFlashMessage(); ?>

    <!-- =====================================================
         STATUS FILTER CARDS
         ===================================================== -->

    <div class="row g-3 mb-4">

        <div class="col-md-6 col-xl-3">

            <a
                href="<?= BASE_URL ?>admin/tickets.php"
                class="text-decoration-none"
            >

                <div class="card dashboard-card h-100">

                    <div class="card-body">

                        <small class="text-muted">
                            All Tickets
                        </small>

                        <h3 class="fw-bold mt-2 mb-0">
                            <?= $totalTickets ?>
                        </h3>

                    </div>

                </div>

            </a>

        </div>

        <div class="col-md-6 col-xl-3">

            <a
                href="<?= BASE_URL ?>admin/tickets.php?status=open"
                class="text-decoration-none"
            >

                <div class="card dashboard-card h-100">

                    <div class="card-body">

                        <small class="text-muted">
                            Open
                        </small>

                        <h3 class="fw-bold mt-2 mb-0">
                            <?= $statusCounts['open'] ?? 0 ?>
                        </h3>

                    </div>

                </div>

            </a>

        </div>

        <div class="col-md-6 col-xl-3">

            <a
                href="<?= BASE_URL ?>admin/tickets.php?status=assigned"
                class="text-decoration-none"
            >

                <div class="card dashboard-card h-100">

                    <div class="card-body">

                        <small class="text-muted">
                            Assigned
                        </small>

                        <h3 class="fw-bold mt-2 mb-0">
                            <?= $statusCounts['assigned'] ?? 0 ?>
                        </h3>

                    </div>

                </div>

            </a>

        </div>

        <div class="col-md-6 col-xl-3">

            <a
                href="<?= BASE_URL ?>admin/tickets.php?status=in_progress"
                class="text-decoration-none"
            >

                <div class="card dashboard-card h-100">

                    <div class="card-body">

                        <small class="text-muted">
                            In Progress
                        </small>

                        <h3 class="fw-bold mt-2 mb-0">
                            <?= $statusCounts['in_progress'] ?? 0 ?>
                        </h3>

                    </div>

                </div>

            </a>

        </div>

    </div>

    <!-- =====================================================
         SEARCH
         ===================================================== -->

    <div class="card dashboard-card mb-4">

        <div class="card-body">

            <form
                method="GET"
                class="row g-3"
            >

                <div class="col-md-8">

                    <input
                        type="text"
                        name="search"
                        class="form-control"
                        placeholder="Search ticket number, subject or employee..."
                        value="<?= e($search) ?>"
                    >

                </div>

                <div class="col-md-3">

                    <select
                        name="status"
                        class="form-select"
                    >

                        <?php foreach ($allowedStatuses as $item): ?>

                            <option
                                value="<?= e($item) ?>"
                                <?= $status === $item
                                    ? 'selected'
                                    : '' ?>
                            >

                                <?= e(
                                    $item === 'all'
                                        ? 'All Statuses'
                                        : ucwords(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $item
                                            )
                                        )
                                ) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="col-md-1">

                    <button
                        type="submit"
                        class="btn btn-primary w-100"
                    >
                        Search
                    </button>

                </div>

            </form>

        </div>

    </div>

    <!-- =====================================================
         TICKET TABLE
         ===================================================== -->

    <div class="card dashboard-card">

        <div class="card-body">

            <div class="table-responsive">

                <table class="table align-middle">

                    <thead>

                        <tr>

                            <th>
                                Ticket
                            </th>

                            <th>
                                Employee
                            </th>

                            <th>
                                Subject
                            </th>

                            <th>
                                Category
                            </th>

                            <th>
                                Priority
                            </th>

                            <th>
                                Technician
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Created
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>

                    <tbody>

                    <?php if (empty($tickets)): ?>

                        <tr>

                            <td
                                colspan="9"
                                class="text-center py-5"
                            >

                                <div class="text-muted">

                                    No tickets found.

                                </div>

                            </td>

                        </tr>

                    <?php endif; ?>

                    <?php foreach ($tickets as $ticket): ?>

                        <tr>

                            <!-- Ticket -->

                            <td>

                                <a
                                    href="<?= BASE_URL ?>admin/ticket_view.php?id=<?= (int) $ticket['id'] ?>"
                                    class="fw-semibold text-decoration-none"
                                >

                                    <?= e(
                                        $ticket['ticket_number']
                                    ) ?>

                                </a>

                            </td>

                            <!-- Employee -->

                            <td>

                                <?= e(
                                    $ticket['employee_name']
                                ) ?>

                            </td>

                            <!-- Subject -->

                            <td>

                                <?= e(
                                    $ticket['subject']
                                ) ?>

                            </td>

                            <!-- Category -->

                            <td>

                                <?= e(
                                    $ticket['category_name']
                                    ?? 'N/A'
                                ) ?>

                            </td>

                            <!-- Priority -->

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

                            <!-- Technician -->

                            <td>

                                <?php if (
                                    $ticket['technician_name']
                                ): ?>

                                    <?= e(
                                        $ticket['technician_name']
                                    ) ?>

                                <?php else: ?>

                                    <span class="text-muted">

                                        Unassigned

                                    </span>

                                <?php endif; ?>

                            </td>

                            <!-- Status -->

                            <td>

                                <?php

                                $statusClass = match (
                                    $ticket['status']
                                ) {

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

                            <!-- Created -->

                            <td>

                                <small class="text-muted">

                                    <?= e(
                                        $ticket['created_at']
                                    ) ?>

                                </small>

                            </td>

                            <!-- Action -->

                            <td>

                                <a
                                    href="<?= BASE_URL ?>admin/ticket_view.php?id=<?= (int) $ticket['id'] ?>"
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
