<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";
require_once "../includes/attachment_helpers.php";
require_once "../includes/asset_helpers.php";

requireRole('technician');

$technicianId = (int) getUserId();

$ticketId = (int) ($_GET['id'] ?? 0);

if ($ticketId <= 0) {

    setFlashMessage(
        'danger',
        'Invalid ticket.'
    );

    redirect(
        BASE_URL . "technician/tickets.php"
    );

}

// =========================================================
// GET ONLY MY TICKET
// =========================================================

$stmt = $pdo->prepare("
    SELECT

        t.*,

        c.name AS category_name,

        employee.name AS employee_name,
        employee.email AS employee_email

    FROM tickets t

    INNER JOIN users employee
        ON t.employee_id = employee.id

    LEFT JOIN categories c
        ON t.category_id = c.id

    WHERE t.id = ?

    AND t.technician_id = ?

    LIMIT 1
");

$stmt->execute([
    $ticketId,
    $technicianId
]);

$ticket =
    $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {

    setFlashMessage(
        'danger',
        'Ticket not found or it is not assigned to you.'
    );

    redirect(
        BASE_URL . "technician/tickets.php"
    );

}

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

$comments =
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
            href="<?= BASE_URL ?>technician/tickets.php"
            class="btn btn-outline-secondary"
        >

            ← Back

        </a>

    </div>

    <div class="row g-4">

        <!-- =================================================
             LEFT
             ================================================= -->

        <div class="col-lg-8">

            <div class="card dashboard-card mb-4">

                <div class="card-body">

                    <div class="row g-4">

                        <div class="col-md-6">

                            <small class="text-muted">
                                Employee
                            </small>

                            <div class="fw-semibold mt-1">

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

                        <div class="col-md-3">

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

                        <div class="col-md-3">

                            <small class="text-muted">
                                Priority
                            </small>

                            <div class="mt-1">

                                <span class="badge bg-primary">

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

                    <h5 class="fw-bold">
                        Problem Description
                    </h5>

                    <div class="mt-3">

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
                    <?= displayTicketAttachments($pdo, $ticket['id'], 'technician', getUserId(), $ticket['status']) ?>
                </div>

            </div>

            <!-- =================================================
                 CONVERSATION
                 ================================================= -->

            <div class="card dashboard-card">

                <div class="card-body">

                    <h5 class="fw-bold mb-4">

                        Conversation

                    </h5>

                    <?php if (empty($comments)): ?>

                        <p class="text-muted">

                            No comments yet.

                        </p>

                    <?php endif; ?>

                    <?php foreach ($comments as $comment): ?>

                        <div class="border rounded p-3 mb-3">

                            <div
                                class="d-flex justify-content-between"
                            >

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

                    <hr class="my-4">

                    <!-- COMMENT FORM -->

                    <form
                        method="POST"
                        action="<?= BASE_URL ?>technician/add_comment.php"
                    >

                        <input
                            type="hidden"
                            name="ticket_id"
                            value="<?= (int) $ticket['id'] ?>"
                        >

                        <div class="mb-3">

                            <label class="form-label fw-semibold">

                                Add Comment

                            </label>

                            <textarea
                                name="comment"
                                class="form-control"
                                rows="4"
                                placeholder="Describe your troubleshooting or ask the employee for more information..."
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
             RIGHT
             ================================================= -->

        <div class="col-lg-4">

            <!-- STATUS -->

            <div class="card dashboard-card mb-4">

                <div class="card-body">

                    <h5 class="fw-bold mb-4">

                        Update Ticket

                    </h5>

                    <form
                        method="POST"
                        action="<?= BASE_URL ?>technician/update_ticket.php"
                    >

                        <input
                            type="hidden"
                            name="ticket_id"
                            value="<?= (int) $ticket['id'] ?>"
                        >

                        <div class="mb-3">

                            <label class="form-label fw-semibold">

                                Status

                            </label>

                            <select
                                name="status"
                                class="form-select"
                                required
                            >

                                <?php

                                $technicianStatuses = [

                                    'assigned' =>
                                        'Assigned',

                                    'in_progress' =>
                                        'In Progress',

                                    'waiting_user' =>
                                        'Waiting for User',

                                    'reopened' =>
                                        'Reopened',

                                    'resolved' =>
                                        'Resolved'

                                ];

                                ?>

                                <?php foreach (
                                    $technicianStatuses
                                    as $value => $label
                                ): ?>

                                    <option
                                        value="<?= e($value) ?>"
                                        <?= $ticket['status'] === $value
                                            ? 'selected'
                                            : '' ?>
                                    >

                                        <?= e($label) ?>

                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary w-100"
                        >

                            Update Status

                        </button>

                    </form>

                </div>

            </div>

            <!-- TIMELINE -->

            <div class="card dashboard-card">

                <div class="card-body">

                    <h5 class="fw-bold mb-4">
                        Timeline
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
                                ?? 'Not available'
                            ) ?>

                        </div>

                    </div>

                    <div>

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

                </div>

            </div>

        </div>

    </div>

</main>

<?php require_once "../includes/footer.php"; ?>
