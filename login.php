<?php

require_once "config/database.php";
require_once "includes/auth.php";
require_once "includes/functions.php";

/*
|--------------------------------------------------------------------------
| If already logged in
|--------------------------------------------------------------------------
|
| Don't allow a logged-in user to see the login page again.
|
*/

if (isLoggedIn()) {

    if ((int) ($_SESSION['must_change_password'] ?? 0) === 1) {
        redirect(BASE_URL . "change_password.php");
    }

    $role = getUserRole();

    if ($role === 'admin') {

        redirect(BASE_URL . "admin/dashboard.php");

    } elseif ($role === 'technician') {

        redirect(BASE_URL . "technician/dashboard.php");

    } elseif ($role === 'employee') {

        redirect(BASE_URL . "employee/dashboard.php");

    }
}

$error = "";

$loginSuggestions = [];

try {
    $suggestionStmt = $pdo->query("SELECT COALESCE(username, email) as login_value FROM users WHERE status = 'active' ORDER BY COALESCE(username, email) ASC");
    while ($row = $suggestionStmt->fetch(PDO::FETCH_ASSOC)) {
        $loginValue = trim((string) ($row['login_value'] ?? ''));

        if ($loginValue !== '') {
            $loginSuggestions[] = $loginValue;
        }
    }
} catch (Exception $e) {
    $loginSuggestions = [];
}

usort($loginSuggestions, function ($a, $b) {
    $aLower = strtolower($a);
    $bLower = strtolower($b);

    $aAdmin = str_starts_with($aLower, 'admin') ? 0 : 1;
    $bAdmin = str_starts_with($bLower, 'admin') ? 0 : 1;

    if ($aAdmin !== $bAdmin) {
        return $aAdmin <=> $bAdmin;
    }

    return strcmp($aLower, $bLower);
});

$loginSuggestionsJson = json_encode($loginSuggestions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

/*
|--------------------------------------------------------------------------
| Process Login
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | Basic Validation
    |--------------------------------------------------------------------------
    */

    if ($username === '' || $password === '') {

        $error = "Please enter your username and password.";

    } else {

        /*
        |--------------------------------------------------------------------------
        | Find User
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare("
            SELECT
                id,
                name,
                email,
                password,
                role,
                status,
                must_change_password
            FROM users
            WHERE username = ? OR email = ?
            LIMIT 1
        ");

        $stmt->execute([$username, $username]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        /*
        |--------------------------------------------------------------------------
        | Check User
        |--------------------------------------------------------------------------
        */

        if (!$user) {

            $error = "Invalid username or password.";

        } elseif ($user['status'] !== 'active') {

            $error = "Your account is inactive. Please contact the administrator.";

        } elseif (!password_verify($password, $user['password'])) {

            $error = "Invalid username or password.";

        } else {

            /*
            |--------------------------------------------------------------------------
            | Login Successful
            |--------------------------------------------------------------------------
            */

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['must_change_password'] = (int) ($user['must_change_password'] ?? 0);

            /*
            |--------------------------------------------------------------------------
            | Update Last Login
            |--------------------------------------------------------------------------
            */

            $update = $pdo->prepare("
                UPDATE users
                SET last_login = NOW()
                WHERE id = ?
            ");

            $update->execute([$user['id']]);

            if ((int) $user['must_change_password'] === 1) {

                setFlashMessage(
                    'warning',
                    'Please change your password before continuing.'
                );

                redirect(BASE_URL . "change_password.php");

            }

            /*
            |--------------------------------------------------------------------------
            | Redirect Based on Role
            |--------------------------------------------------------------------------
            */

            if ($user['role'] === 'admin') {

                redirect(BASE_URL . "admin/dashboard.php");

            } elseif ($user['role'] === 'technician') {

                redirect(BASE_URL . "technician/dashboard.php");

            } elseif ($user['role'] === 'employee') {

                redirect(BASE_URL . "employee/dashboard.php");

            } else {

                $error = "Invalid user role.";

            }

        }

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

<title>Login - NVI Help Desk</title>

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

    .form-options {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        font-size: 13px;
        gap: 10px;
    }

    .forgot-password-link {
        color: #2c3e50;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.3s;
    }

    .forgot-password-link:hover {
        color: #1a252f;
        text-decoration: underline;
    }

    .forgot-message {
        font-size: 12px;
        color: #666;
        margin-bottom: 25px;
        padding: 10px 12px;
        background: #fef3c7;
        border-left: 3px solid #f59e0b;
        border-radius: 4px;
    }

    .auth-links {
        text-align: center;
        margin-top: 20px;
        padding-top: 20px;
        border-top: 1px solid #e0e0e0;
    }

    .auth-links p {
        font-size: 13px;
        color: #666;
        margin: 0 0 10px 0;
    }

    .auth-links a {
        color: #2c3e50;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.3s;
    }

    .auth-links a:hover {
        color: #1a252f;
        text-decoration: underline;
    }
        display: flex;
        gap: 12px;
    }

    .login-btn {
        flex: 1;
        padding: 12px 20px;
        background: linear-gradient(135deg, #2c3e50 0%, #1a252f 100%);
        color: white;
        border: none;
        border-radius: 6px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: box-shadow 0.2s;
    }

    .login-btn:hover {
        box-shadow: 0 4px 12px rgba(44, 62, 80, 0.3);
    }

    .back-home-btn {
        flex: 1;
        padding: 12px 20px;
        background: white;
        color: #333;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .back-home-btn:hover {
        background: #f9f9f9;
        border-color: #999;
        color: #000;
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

    .copyright {
        text-align: center;
        font-size: 12px;
        color: #999;
        margin-top: 30px;
        padding-top: 20px;
        border-top: 1px solid #e0e0e0;
    }

    .back-button-float {
        position: fixed;
        top: 20px;
        left: 20px;
        z-index: 9999;
        background: rgba(44, 62, 80, 0.9);
        color: white;
        border: none;
        padding: 10px 15px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 18px;
        transition: background 0.3s;
    }

    .back-button-float:hover {
        background: rgba(44, 62, 80, 1);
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

        .button-group {
            flex-direction: column;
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
                    <i class="fas fa-headset"></i>
                </div>
                <div class="mascot-text">
                    NVI IT<br>
                    <span>support</span>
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
                    <i class="fas fa-lock"></i>
                    Secure connection • Session encrypted • Brute force protection active
                </div>
            </div>

            <?php displayFlashMessage(); ?>

            <?php if ($error): ?>
                <div class="error-message">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <!-- Username -->
                <div class="form-group">
                    <label for="username">Username / ID</label>
                    <div class="input-group-custom">
                        <i class="fas fa-user icon-left"></i>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            list="login-username-suggestions"
                            autocomplete="username"
                            placeholder="Enter username (e.g., NVI/001 or admin)"
                            required
                        >
                        <datalist id="login-username-suggestions">
                            <?php foreach ($loginSuggestions as $suggestedUsername): ?>
                                <option value="<?= e($suggestedUsername) ?>">
                            <?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-group-custom">
                        <i class="fas fa-lock icon-left"></i>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter password"
                            required
                        >
                        <i class="fas fa-eye toggle-password" onclick="togglePassword('password')"></i>
                    </div>
                </div>

                <!-- Form Options -->
                <div class="form-options">
                    <a href="<?= BASE_URL ?>forgot_password.php" class="forgot-password-link">
                        Forgot Your Password?
                    </a>
                </div>

                <!-- Login Button -->
                <button type="submit" class="login-btn" style="width: 100%; margin-bottom: 15px;">
                    Login
                </button>

            </form>

            <!-- Register and Additional Links -->
            <div class="auth-links">
                <p>Don't Have An Account? <a href="<?= BASE_URL ?>register.php">Register Now</a></p>
                <p><a href="<?= BASE_URL ?>" class="forgot-password-link">Back to Home</a></p>
            </div>

            <div class="copyright">
                Copyright © 2026. All rights reserved.
            </div>

        </div>

    </div>

</div>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js">
</script>

<script>
    const loginSuggestions = <?= $loginSuggestionsJson ?>;
    const usernameInput = document.getElementById('username');

    if (usernameInput) {
        usernameInput.addEventListener('keydown', function (event) {
            if (event.key !== 'Tab' || !this.value.trim()) {
                return;
            }

            const typedValue = this.value.trim().toLowerCase();
            const match = loginSuggestions
                .filter(username => username.toLowerCase().startsWith(typedValue))
                .sort((a, b) => {
                    const aRank = a.toLowerCase().startsWith('admin') ? 0 : 1;
                    const bRank = b.toLowerCase().startsWith('admin') ? 0 : 1;
                    return aRank - bRank || a.localeCompare(b);
                })[0];

            if (match) {
                this.value = match;
            }
        });
    }

    document.querySelectorAll('.alert').forEach((alert) => {
        setTimeout(() => {
            alert.classList.remove('show');
            alert.classList.add('fade');
            setTimeout(() => alert.remove(), 300);
        }, 3000);
    });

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
