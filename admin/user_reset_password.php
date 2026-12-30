<?php

require_once "../config/config.php";
require_once "../config/database.php";
require_once "../includes/auth.php";
require_once "../includes/functions.php";

requireRole('admin');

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
// Get User
// =========================================================

$stmt = $pdo->prepare("
    SELECT
        id,
        name,
        email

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

$error = "";

// =========================================================
// Process
// =========================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $password = $_POST['password'] ?? '';

    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirmPassword) {

        $error = "Passwords do not match.";

    } else {

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        $stmt = $pdo->prepare("
            UPDATE users

            SET password = ?,
                must_change_password = 1

            WHERE id = ?
        ");

        $stmt->execute([
            $hashedPassword,
            $userId
        ]);

        // Activity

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
            'Password Reset',
            "Reset password for {$user['name']}"
        ]);

        setFlashMessage(
            'success',
            'Password reset successfully.'
        );

        redirect(
            BASE_URL . "admin/users.php"
        );

    }

}

require_once "../includes/header.php";

require_once "../includes/navbar.php";

require_once "../includes/sidebar.php";

?>

<main class="main-content">

    <div class="mb-4">

        <h2 class="fw-bold mb-1">
            Reset Password
        </h2>

        <p class="text-muted mb-0">

            Reset password for
            <strong><?= e($user['name']) ?></strong>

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

                <div class="mb-3">

                    <label class="form-label">
                        New Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        class="form-control"
                        minlength="8"
                        required
                    >

                </div>

                <div class="mb-4">

                    <label class="form-label">
                        Confirm Password
                    </label>

                    <input
                        type="password"
                        name="confirm_password"
                        class="form-control"
                        minlength="8"
                        required
                    >

                </div>

                <div class="d-flex gap-2">

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        Reset Password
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
