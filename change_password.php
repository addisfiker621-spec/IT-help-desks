<?php

require_once __DIR__ . "/config/config.php";
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/functions.php";

requireLogin();

if ((int) ($_SESSION['must_change_password'] ?? 0) !== 1) {
    $role = getUserRole();

    if ($role === 'admin') {
        redirect(BASE_URL . "admin/dashboard.php");
    }

    if ($role === 'technician') {
        redirect(BASE_URL . "technician/dashboard.php");
    }

    if ($role === 'employee') {
        redirect(BASE_URL . "employee/dashboard.php");
    }

    redirect(BASE_URL . "login.php");
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $userId = (int) getUserId();

    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $storedHash = $stmt->fetchColumn();

    if (!$storedHash) {
        $error = 'User account not found.';
    } elseif (!password_verify($currentPassword, $storedHash)) {
        $error = 'Your current password is incorrect.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'New password must contain at least 8 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New password and confirmation do not match.';
    } elseif ($currentPassword === $newPassword) {
        $error = 'New password must be different from the current password.';
    } else {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare(
            "UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?"
        );
        $stmt->execute([$newHash, $userId]);

        $_SESSION['must_change_password'] = 0;

        setFlashMessage('success', 'Password changed successfully. Welcome back!');

        $role = getUserRole();

        if ($role === 'admin') {
            redirect(BASE_URL . "admin/dashboard.php");
        }

        if ($role === 'technician') {
            redirect(BASE_URL . "technician/dashboard.php");
        }

        redirect(BASE_URL . "employee/dashboard.php");
    }
}
?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Change Password - NVI Help Desk</title>

<link
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css"
    rel="stylesheet"
>

<link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
>

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        background: #f0f2f5;
        min-height: 100vh;
        display: flex;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    }

    .login-container {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        padding: 20px;
    }

    .login-wrapper {
        display: flex;
        background: white;
        border-radius: 12px;
        box-shadow: 0 15px 50px rgba(0, 0, 0, 0.15);
        width: 100%;
        max-width: 1000px;
        min-height: 600px;
        overflow: hidden;
        transform: scale(0.8);
        transform-origin: top center;
    }

    .login-left {
        flex: 1;
        background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 30px;
        min-height: 600px;
    }

    .mascot-container {
        text-align: center;
        color: white;
    }

    .mascot-icon {
        font-size: 140px;
        margin-bottom: 20px;
        opacity: 0.95;
    }

    .mascot-text {
        font-size: 24px;
        font-weight: 700;
        margin-top: 20px;
        letter-spacing: 1px;
    }

    .mascot-text span {
        color: #ff6b6b;
    }

    .login-right {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        padding: 50px 45px;
    }

    .login-header {
        margin-bottom: 10px;
    }

    .login-title {
        font-size: 28px;
        font-weight: 700;
        color: #2c3e50;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .security-badge {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        color: #666;
        margin-top: 12px;
        margin-bottom: 30px;
        padding: 8px 12px;
        background: #f0f9ff;
        border-radius: 6px;
        width: fit-content;
    }

    .security-badge i {
        color: #10b981;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        font-size: 13px;
        font-weight: 600;
        color: #333;
        display: block;
        margin-bottom: 8px;
    }

    .input-group-custom {
        position: relative;
        display: flex;
        align-items: center;
    }

    .input-group-custom i.icon-left {
        position: absolute;
        left: 12px;
        color: #999;
        font-size: 14px;
        pointer-events: none;
    }

    .form-group input {
        width: 100%;
        padding: 12px 38px 12px 38px;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        font-size: 14px;
        transition: border-color 0.3s, box-shadow 0.3s;
    }

    .form-group input:focus {
        outline: none;
        border-color: #2c3e50;
        box-shadow: 0 0 0 3px rgba(44, 62, 80, 0.1);
    }

    .toggle-password {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: #999;
        font-size: 16px;
        transition: color 0.3s;
        z-index: 10;
    }

    .toggle-password:hover {
        color: #2c3e50;
    }

    .error-message {
        background-color: #fee;
        color: #c33;
        padding: 12px 15px;
        border-radius: 6px;
        margin-bottom: 20px;
        border-left: 4px solid #c33;
        font-size: 13px;
    }

    .success-message {
        background-color: #d4edda;
        color: #155724;
        padding: 12px 15px;
        border-radius: 6px;
        margin-bottom: 20px;
        border-left: 4px solid #28a745;
        font-size: 13px;
    }

    .copyright {
        text-align: center;
        font-size: 12px;
        color: #999;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #e0e0e0;
    }

    .password-info {
        font-size: 12px;
        color: #666;
        margin-top: 8px;
        font-style: italic;
    }

    .login-btn {
        padding: 12px 20px;
        background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
        color: white;
        border: none;
        border-radius: 6px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: box-shadow 0.2s;
        width: 100%;
    }

    .login-btn:hover {
        box-shadow: 0 4px 12px rgba(44, 62, 80, 0.3);
    }

    @media (max-width: 768px) {
        .login-wrapper {
            flex-direction: column;
            min-height: auto;
        }

        .login-left {
            padding: 30px 20px;
            min-height: 300px;
        }

        .mascot-icon {
            font-size: 100px;
        }

        .mascot-text {
            font-size: 18px;
        }

        .login-right {
            padding: 30px 20px;
        }
    }
</style>

<link
    rel="stylesheet"
    href="<?= BASE_URL ?>assets/css/style.css"
>

</head>

<body>

<div class="login-container">

    <div class="login-wrapper">

        <!-- Left Side - Mascot -->
        <div class="login-left">
            <div class="mascot-container">
                <div class="mascot-icon">
                    <i class="fas fa-lock"></i>
                </div>
                <div class="mascot-text">
                    Secure Your<br>
                    <span>Account</span>
                </div>
            </div>
        </div>

        <!-- Right Side - Form -->
        <div class="login-right">

            <div class="login-header">
                <h1 class="login-title">
                    <i class="fas fa-link"></i> NVI Help Desk
                </h1>
                <div class="security-badge">
                    <i class="fas fa-exclamation-circle"></i>
                    Password change required • Secure connection active
                </div>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <!-- Current Password -->
                <div class="form-group">
                    <label for="current_password">Current Password</label>
                    <div class="input-group-custom">
                        <i class="fas fa-key icon-left"></i>
                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            placeholder="Enter current password"
                            required
                        >
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('current_password')"></i>
                    </div>
                </div>

                <!-- New Password -->
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock icon-left"></i>
                        <input
                            type="password"
                            id="new_password"
                            name="new_password"
                            placeholder="Enter new password"
                            minlength="8"
                            required
                        >
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('new_password')"></i>
                    </div>
                    <div class="password-info">
                        Minimum 8 characters
                    </div>
                </div>

                <!-- Confirm Password -->
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock icon-left"></i>
                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirm new password"
                            minlength="8"
                            required
                        >
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password')"></i>
                    </div>
                </div>

                <!-- Submit Button -->
                <button type="submit" class="login-btn" style="margin-bottom: 15px;">
                    Update Password
                </button>

            </form>

            <div class="copyright">
                This is required before you can continue to the dashboard.
            </div>

        </div>

    </div>

</div>

<script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const icon = event.target;

        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            field.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
</script>

</body>

</html>
