<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";
require_once "../includes/attachment_helpers.php";
require_once "../includes/asset_helpers.php";

requireRole('admin');

$ticketId = (int) ($_GET['id'] ?? 0);

if ($ticketId <= 0) {

    setFlashMessage(
        'danger',
        'Invalid ticket.'
    );

    redirect(
        BASE_URL . "admin/tickets.php"
    );

}

// =========================================================
// GET TICKET
// =========================================================

$stmt = $pdo->prepare("
    SELECT

        t.*,

        c.name AS category_name,

        employee.name AS employee_name,
        employee.email AS employee_email,

        technician.name AS technician_name

    FROM tickets t

    INNER JOIN users employee
        ON t.employee_id = employee.id

    LEFT JOIN users technician
        ON t.technician_id = technician.id

    LEFT JOIN categories c
        ON t.category_id = c.id

    WHERE t.id = ?

    LIMIT 1
");

$stmt->execute([$ticketId]);

$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {

    setFlashMessage(
        'danger',
        'Ticket not found.'
    );

    redirect(
        BASE_URL . "admin/tickets.php"
    );

}

// =========================================================
// GET TECHNICIANS
// =========================================================

$stmt = $pdo->query("
    SELECT
        id,
        name,
        email

    FROM users

    WHERE role = 'technician'
    AND status = 'active'

    ORDER BY name ASC
");

$technicians = $stmt->fetchAll(PDO::FETCH_ASSOC);

// =========================================================
// COMMENTS
// =========================================================

$stmt = $pdo->prepare("
    SELECT

        tc.id,
        tc.comment,
        tc.created_at,
        tc.type,

        u.name AS user_name,
        u.role

    FROM ticket_comments tc

    INNER JOIN users u
        ON tc.user_id = u.id

    WHERE tc.ticket_id = ?

    ORDER BY tc.created_at ASC
");

$stmt->execute([$ticketId]);

$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../includes/header.php";

require_once "../includes/navbar.php";

require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <?php displayFlashMessage(); ?>

    <!-- =====================================================
         HEADER
         ===================================================== -->

    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>

            <h2 class="fw-bold mb-1">

                <?= e(
                    $ticket['ticket_number']
                ) ?>

            </h2>

            <p class="text-muted mb-0">

                <?= e(
                    $ticket['subject']
                ) ?>

            </p>

        </div>

        <a
            href="<?= BASE_URL ?>admin/tickets.php"
            class="btn btn-outline-secondary"
        >

            ← Back to Tickets

        </a>

    </div>

    <div class="row g-4">

        <!-- =================================================
             LEFT SIDE
             ================================================= -->

        <div class="col-lg-8">

            <!-- Ticket Information -->

            <div class="card dashboard-card mb-4">

                <div class="card-body">

                    <div class="row g-4">

                        <div class="col-md-8">

                            <small class="text-muted">
                                Subject
                            </small>

                            <div class="fw-semibold mt-1">

                                <?= e(
                                    $ticket['subject']
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-4">

                            <small class="text-muted">
                                Status
                            </small>

                            <div class="mt-1">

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

                            </div>

                        </div>

                        <div class="col-md-4">

                            <small class="text-muted">
                                Employee
                            </small>

                            <div class="mt-1 fw-semibold">

                                <?= e(
                                    $ticket['employee_name']
                                ) ?>

                            </div>

                            <small class="text-muted">

                                <?= e(
                                    $ticket['employee_email']
                                ) ?>

                            </small>

                        </div>

                        <div class="col-md-4">

                            <small class="text-muted">
                                Category
                            </small>

                            <div class="mt-1">

                                <?= e(
                                    $ticket['category_name']
                                    ?? 'N/A'
                                ) ?>

                            </div>

                        </div>

                        <div class="col-md-4">

                            <small class="text-muted">
                                Priority
                            </small>

                            <div class="mt-1">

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

                            </div>

                        </div>

                    </div>

                    <hr class="my-4">

                    <small class="text-muted">
                        Problem Description
                    </small>

                    <div class="mt-2">

                        <?= nl2br(
                            e(
                                $ticket['description']
                            )
                        ) ?>

                    </div>

                </div>

            </div>

            <!-- =================================================
                 ASSET INFORMATION (if related)
                 ================================================= -->

            <?php if ($ticket['asset_id']): ?>
                <?= displayAssetCard($pdo, $ticket['asset_id']) ?>
            <?php endif; ?>

            <!-- =================================================
                 ATTACHMENTS
                 ================================================= -->

            <div class="card dashboard-card">

                <div class="card-header bg-light border-bottom">
                    <h5 class="mb-0">📎 Attachments</h5>
                </div>

                <div class="card-body">
                    <?= displayTicketAttachments($pdo, $ticket['id'], 'admin', getUserId(), $ticket['status']) ?>
                </div>

            </div>

            <!-- =================================================
                 COMMENTS
                 ================================================= -->

            <div class="card dashboard-card">

                <div class="card-body">

                    <h5 class="fw-bold mb-4">
                        Ticket Conversation
                    </h5>

                    <?php if (empty($comments)): ?>

                        <p class="text-muted">
                            No comments yet.
                        </p>

                    <?php else: ?>

                        <?php foreach ($comments as $comment): ?>

                            <div class="border rounded p-3 mb-3">

                                <div class="d-flex justify-content-between">

                                    <div>

                                        <strong>

                                            <?= e(
                                                $comment['user_name']
                                            ) ?>

                                        </strong>

                                        <span
                                            class="badge bg-secondary ms-2"
                                        >

                                            <?= e(
                                                ucfirst(
                                                    $comment['role']
                                                )
                                            ) ?>

                                        </span>

                                        <span
                                            class="badge <?= $comment['type'] === 'internal' ? 'bg-warning' : 'bg-info' ?> ms-2"
                                        >

                                            <?= $comment['type'] === 'internal' ? '🔒 Internal' : '🌐 Public' ?>

                                        </span>

                                    </div>

                                    <small class="text-muted">

                                        <?= e(
                                            $comment['created_at']
                                        ) ?>

                                    </small>

                                </div>

                                <div class="mt-2">

                                    <?= nl2br(
                                        e(
                                            $comment['comment']
                                        )
                                    ) ?>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    <hr class="my-4">

                    <!-- Add Admin Comment -->

                    <form
                        method="POST"
                        action="<?= BASE_URL ?>admin/add_comment.php"
                    >

                        <input
                            type="hidden"
                            name="ticket_id"
                            value="<?= (int) $ticket['id'] ?>"
                        >

                        <div class="mb-3">

                            <label class="form-label fw-semibold">

                                Add Internal/Support Comment

                            </label>

                            <textarea
                                name="comment"
                                class="form-control"
                                rows="4"
                                placeholder="Write a response..."
                                required
                            ></textarea>

                        </div>

                        <!-- Comment Type -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Comment Visibility</label>
                            <div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="comment_type" id="type_public" value="public" checked>
                                    <label class="form-check-label" for="type_public">
                                        🌐 <strong>Public</strong> - Visible to employee and all staff
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="comment_type" id="type_internal" value="internal">
                                    <label class="form-check-label" for="type_internal">
                                        🔒 <strong>Internal</strong> - Only visible to admin and technicians
                                    </label>
                                </div>
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >

                            Add Comment

                        </button>

                    </form>

                </div>

            </div>

        </div>

        <!-- =================================================
             RIGHT SIDE
             ================================================= -->

        <div class="col-lg-4">

            <!-- Assignment -->

            <div class="card dashboard-card mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-4">

                        Technician Assignment

                    </h5>

                    <?php if ($ticket['technician_name']): ?>

                        <div class="alert alert-info">

                            Currently assigned to:

                            <strong>

                                <?= e(
                                    $ticket['technician_name']
                                ) ?>

                            </strong>

                        </div>

                    <?php else: ?>

                        <div class="alert alert-warning">

                            This ticket is currently
                            <strong>unassigned</strong>.

                        </div>

                    <?php endif; ?>

                    <form
                        method="POST"
                        action="<?= BASE_URL ?>admin/assign_ticket.php"
                    >

                        <input
                            type="hidden"
                            name="ticket_id"
                            value="<?= (int) $ticket['id'] ?>"
                        >

                        <div class="mb-3">

                            <label class="form-label fw-semibold">

                                Select Technician

                            </label>

                            <select
                                name="technician_id"
                                class="form-select"
                                required
                            >

                                <option value="">

                                    Select Technician

                                </option>

                                <?php foreach ($technicians as $technician): ?>

                                    <option
                                        value="<?= (int) $technician['id'] ?>"
                                        <?= (int) $ticket['technician_id']
                                            === (int) $technician['id']
                                            ? 'selected'
                                            : '' ?>
                                    >

                                        <?= e(
                                            $technician['name']
                                        ) ?>

                                        —

                                        <?= e(
                                            $technician['email']
                                        ) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >

                            Assign Technician

                        </button>

                    </form>

                </div>

            </div>

            <!-- Ticket Timing -->

            <div class="card dashboard-card">

                <div class="card-body">

                    <h5 class="fw-bold mb-4">
                        Ticket Timeline
                    </h5>

                    <div class="mb-3">

                        <small class="text-muted">
                            Created
                        </small>

                        <div>
                            <?= e(
                                $ticket['created_at']
                            ) ?>
                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">
                            Assigned
                        </small>

                        <div>

                            <?= e(
                                $ticket['assigned_at']
                                ?? 'Not assigned'
                            ) ?>

                        </div>

                    </div>

                    <div class="mb-3">

                        <small class="text-muted">
                            Resolved
                        </small>

                        <div>

                            <?= e(
                                $ticket['resolved_at']
                                ?? 'Not resolved'
                            ) ?>

                        </div>

                    </div>

                    <div>

                        <small class="text-muted">
                            Closed
                        </small>

                        <div>

                            <?= e(
                                $ticket['closed_at']
                                ?? 'Not closed'
                            ) ?>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

</main>

<?php require_once "../includes/footer.php"; ?>
