<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('admin');

// =========================================================
// GET USER ID
// =========================================================

$userId = (int) ($_GET['id'] ?? 0);

if ($userId <= 0) {

    setFlashMessage(
        'danger',
        'Invalid user.'
    );

    redirect(
        BASE_URL . "admin/users.php"
    );

}

// =========================================================
// GET USER
// =========================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        name,
        username,
        email,
        role,
        department_id,
        status

    FROM users

    WHERE id = ?

    LIMIT 1
");

$stmt->execute([$userId]);

$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {

    setFlashMessage(
        'danger',
        'User not found.'
    );

    redirect(
        BASE_URL . "admin/users.php"
    );

}

// =========================================================
// DEPARTMENTS
// =========================================================

$stmt = $pdo->query("
    SELECT
        id,
        name

    FROM departments

    WHERE status = 'active'

    ORDER BY name ASC
");

$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$error = "";

// =========================================================
// PROCESS FORM
// =========================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');

    $username = trim($_POST['username'] ?? '');

    $email = trim($_POST['email'] ?? '');

    $role = $_POST['role'] ?? '';

    $departmentId = (int) ($_POST['department_id'] ?? 0);

    $status = $_POST['status'] ?? 'active';

    // -----------------------------------------------------
    // Validation
    // -----------------------------------------------------

    if ($name === '') {

        $error = "Name is required.";

    } elseif ($username === '') {

        $error = "Username is required.";

    } elseif (!preg_match('/^[A-Z0-9\/\-_]+$/i', $username)) {

        $error = "Username can only contain letters, numbers, slashes, hyphens, and underscores.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (!in_array($role, ['admin', 'technician', 'employee'], true)) {

        $error = "Invalid role.";

    } elseif ($departmentId <= 0) {

        $error = "Please select a department.";

    } elseif (!in_array($status, ['active', 'inactive'], true)) {

        $error = "Invalid status.";

    } elseif (
        $userId === (int) getUserId()
        && $status !== 'active'
    ) {

        $error = "You cannot deactivate your own account.";

    } else {

        // -------------------------------------------------
        // Duplicate Username
        // -------------------------------------------------

        $stmt = $pdo->prepare("
            SELECT id
            FROM users
            WHERE username = ?
            AND id != ?
            LIMIT 1
        ");

        $stmt->execute([
            $username,
            $userId
        ]);

        if ($stmt->fetch()) {

            $error = "Another user already uses this username.";

        } else {

            // -------------------------------------------------
            // Duplicate Email
            // -------------------------------------------------

            $stmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                AND id != ?
                LIMIT 1
            ");

            $stmt->execute([
                $email,
                $userId
            ]);

            if ($stmt->fetch()) {

                $error = "Another user already uses this email.";

            } else {

                // -------------------------------------------------
                // Update
                // -------------------------------------------------

                $stmt = $pdo->prepare("
                    UPDATE users

                    SET
                        name = ?,
                        username = ?,
                        email = ?,
                        role = ?,
                        department_id = ?,
                        status = ?

                    WHERE id = ?
                ");

                $stmt->execute([
                    $name,
                    $username,
                    $email,
                    $role,
                    $departmentId,
                    $status,
                    $userId
                ]);

                // -------------------------------------------------
                // Activity Log
                // -------------------------------------------------

                $stmt = $pdo->prepare("
                    INSERT INTO activity_logs
                    (
                        user_id,
                        action,
                        description
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?
                    )
                ");

                $stmt->execute([
                    getUserId(),
                    'User Updated',
                    "Updated user {$name}"
                ]);

                setFlashMessage(
                    'success',
                    'User updated successfully.'
                );

                redirect(
                    BASE_URL . "admin/users.php"
                );

            }

        }

    }

}

require_once "../includes/header.php";

require_once "../includes/navbar.php";

require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <div class="mb-4">

        <h2 class="fw-bold mb-1">
            Edit User
        </h2>

        <p class="text-muted mb-0">
            Update user account information
        </p>

    </div>

    <?php if ($error): ?>

        <div class="alert alert-danger">

            <?= e($error) ?>

        </div>

    <?php endif; ?>

    <div class="card dashboard-card">

        <div class="card-body p-4">

            <form method="POST">

                <div class="row g-4">

                    <!-- Name -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Full Name
                        </label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            value="<?= e($user['name']) ?>"
                            required
                        >

                    </div>

                    <!-- Username -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Username / ID
                        </label>

                        <input
                            type="text"
                            name="username"
                            class="form-control"
                            value="<?= e($user['username'] ?? '') ?>"
                            placeholder="e.g., NVI/001 or admin"
                            required
                        >

                        <small class="text-muted">
                            Letters, numbers, slashes, hyphens, and underscores only.
                        </small>

                    </div>

                    <!-- Email -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Email
                        </label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            value="<?= e($user['email']) ?>"
                            required
                        >

                    </div>

                    <!-- Role -->

                    <div class="col-md-4">

                        <label class="form-label">
                            Role
                        </label>

                        <select
                            name="role"
                            class="form-select"
                            required
                        >

                            <option
                                value="employee"
                                <?= $user['role'] === 'employee'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Employee
                            </option>

                            <option
                                value="technician"
                                <?= $user['role'] === 'technician'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Technician
                            </option>

                            <option
                                value="admin"
                                <?= $user['role'] === 'admin'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Admin
                            </option>

                        </select>

                    </div>

                    <!-- Department -->

                    <div class="col-md-4">

                        <label class="form-label">
                            Department
                        </label>

                        <select
                            name="department_id"
                            class="form-select"
                            required
                        >

                            <?php foreach ($departments as $department): ?>

                                <option
                                    value="<?= (int) $department['id'] ?>"
                                    <?= (int) $user['department_id']
                                        === (int) $department['id']
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= e($department['name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Status -->

                    <div class="col-md-4">

                        <label class="form-label">
                            Status
                        </label>

                        <select
                            name="status"
                            class="form-select"
                            required
                        >

                            <option
                                value="active"
                                <?= $user['status'] === 'active'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Active
                            </option>

                            <option
                                value="inactive"
                                <?= $user['status'] === 'inactive'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Inactive
                            </option>

                        </select>

                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex gap-2">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Save Changes
                    </button>

                    <a
                        href="<?= BASE_URL ?>admin/users.php"
                        class="btn btn-outline-secondary"
                    >
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </div>

</main>

<?php require_once "../includes/footer.php"; ?>
