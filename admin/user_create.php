<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('admin');

// =========================================================
// LOAD DEPARTMENTS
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

    $password = $_POST['password'] ?? '';

    $role = $_POST['role'] ?? '';

    $departmentId = (int) ($_POST['department_id'] ?? 0);

    // -----------------------------------------------------
    // Validation
    // -----------------------------------------------------

    if ($name === '') {

        $error = "Please enter the user's name.";

    } elseif ($username === '') {

        $error = "Please enter a username.";

    } elseif (!preg_match('/^[A-Z0-9\/\-_]+$/i', $username)) {

        $error = "Username can only contain letters, numbers, slashes, hyphens, and underscores.";

    } elseif ($email === '') {

        $error = "Please enter an email address.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif ($password === '') {

        $error = "Please enter a password.";

    } elseif (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } elseif (!in_array($role, ['technician', 'employee'], true)) {

        $error = "Please select a valid role.";

    } elseif ($departmentId <= 0) {

        $error = "Please select a department.";

    } else {

        // -------------------------------------------------
        // Check Duplicate Username
        // -------------------------------------------------

        $stmt = $pdo->prepare("
            SELECT id
            FROM users
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->execute([$username]);

        if ($stmt->fetch()) {

            $error = "A user with this username already exists.";

        } else {

            // -------------------------------------------------
            // Check Duplicate Email
            // -------------------------------------------------

            $stmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE email = ?
                LIMIT 1
            ");

            $stmt->execute([$email]);

            if ($stmt->fetch()) {

                $error = "A user with this email already exists.";

            } else {

                // ---------------------------------------------
                // Hash Password
                // ---------------------------------------------

                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                // ---------------------------------------------
                // Insert User
                // ---------------------------------------------

                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (
                        department_id,
                        name,
                        username,
                        email,
                        password,
                        role,
                        status,
                        must_change_password
                    )
                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        'active',
                        1
                    )
                ");

                $stmt->execute([
                    $departmentId,
                    $name,
                    $username,
                    $email,
                    $hashedPassword,
                    $role
                ]);

                $newUserId = $pdo->lastInsertId();

                // ---------------------------------------------
                // Activity Log
                // ---------------------------------------------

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
                    'User Created',
                    "Created {$role} account for {$name}"
                ]);

                setFlashMessage(
                    'success',
                    'User created successfully.'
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

    <!-- Header -->

    <div class="mb-4">

        <h2 class="fw-bold mb-1">
            Add User
        </h2>

        <p class="text-muted mb-0">
            Create an employee or technician account
        </p>

    </div>

    <?php if ($error): ?>

        <div class="alert alert-danger">

            <?= e($error) ?>

        </div>

    <?php endif; ?>

    <!-- Form -->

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
                            placeholder="Enter full name"
                            value="<?= e($_POST['name'] ?? '') ?>"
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
                            placeholder="e.g., NVI/001 or admin"
                            value="<?= e($_POST['username'] ?? '') ?>"
                            required
                        >

                        <small class="text-muted">
                            Letters, numbers, slashes, hyphens, and underscores only.
                        </small>

                    </div>

                    <!-- Email -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Email Address
                        </label>

                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            placeholder="user@company.com"
                            value="<?= e($_POST['email'] ?? '') ?>"
                            required
                        >

                    </div>

                    <!-- Role -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Role
                        </label>

                        <select
                            name="role"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Role
                            </option>

                            <option
                                value="employee"
                                <?= ($_POST['role'] ?? '') === 'employee'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Employee
                            </option>

                            <option
                                value="technician"
                                <?= ($_POST['role'] ?? '') === 'technician'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Technician
                            </option>

                        </select>

                    </div>

                    <!-- Department -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Department
                        </label>

                        <select
                            name="department_id"
                            class="form-select"
                            required
                        >

                            <option value="">
                                Select Department
                            </option>

                            <?php foreach ($departments as $department): ?>

                                <option
                                    value="<?= (int) $department['id'] ?>"
                                    <?= (int) ($_POST['department_id'] ?? 0)
                                        === (int) $department['id']
                                        ? 'selected'
                                        : '' ?>
                                >

                                    <?= e($department['name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- Password -->

                    <div class="col-md-6">

                        <label class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            minlength="8"
                            required
                        >

                        <small class="text-muted">
                            Minimum 8 characters.
                        </small>

                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex gap-2">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Create User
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
